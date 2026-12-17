<?php

declare(strict_types=1);

namespace App;

use App\Auth\Auth;
use App\Http\Response;
use App\Http\View;
use App\Models\FormRepository;
use App\Models\SubmissionRepository;
use App\Security\Csrf;
use App\Security\Honeypot;
use App\Security\RateLimiter;
use App\Services\CsvExporter;
use App\Services\FormValidator;

final class App
{
    private View $view;
    private FormRepository $forms;
    private SubmissionRepository $submissions;
    private FormValidator $validator;
    private RateLimiter $limiter;

    public function __construct(private readonly string $root)
    {
        $this->view = new View($root);
        $this->forms = new FormRepository();
        $this->submissions = new SubmissionRepository();
        $this->validator = new FormValidator();
        $this->limiter = new RateLimiter(
            $root . '/storage/rate-limit',
            Config::int('RATE_LIMIT', 30),
            Config::int('RATE_WINDOW', 60)
        );
    }

    public function handle(): void
    {
        Auth::startSession();

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = rtrim($path, '/') ?: '/';

        try {
            Auth::ensureAdminSeeded();
        } catch (\Throwable $e) {
            if (str_starts_with($path, '/api/')) {
                Response::json(503, ['error' => 'Database unavailable', 'detail' => $e->getMessage()]);
                return;
            }
            Response::html('<h1>Database unavailable</h1><p>Start Docker Compose and wait for MySQL to become healthy.</p>', 503);
            return;
        }

        match (true) {
            $method === 'GET' && $path === '/' => $this->home(),
            $method === 'GET' && $path === '/openapi.yaml' => Response::file($this->root . '/openapi.yaml', 'application/yaml'),
            $method === 'GET' && $path === '/api/health' => $this->health(),

            $method === 'GET' && $path === '/admin/login' => $this->loginForm(),
            $method === 'POST' && $path === '/admin/login' => $this->loginSubmit(),
            $method === 'POST' && $path === '/admin/logout' => $this->logout(),

            $method === 'GET' && $path === '/admin' => $this->dashboard(),
            $method === 'GET' && $path === '/admin/forms/new' => $this->formEditor(null),
            $method === 'POST' && $path === '/admin/forms' => $this->formSave(null),
            $method === 'GET' && preg_match('#^/admin/forms/(\d+)/edit$#', $path, $m) === 1 => $this->formEditor((int) $m[1]),
            $method === 'POST' && preg_match('#^/admin/forms/(\d+)$#', $path, $m) === 1 => $this->formSave((int) $m[1]),
            $method === 'POST' && preg_match('#^/admin/forms/(\d+)/delete$#', $path, $m) === 1 => $this->formDelete((int) $m[1]),
            $method === 'GET' && preg_match('#^/admin/forms/(\d+)/submissions$#', $path, $m) === 1 => $this->inbox((int) $m[1]),
            $method === 'GET' && preg_match('#^/admin/forms/(\d+)/export\.csv$#', $path, $m) === 1 => $this->exportCsv((int) $m[1]),

            $method === 'GET' && preg_match('#^/f/([a-z0-9-]+)$#', $path, $m) === 1 => $this->publicForm($m[1]),
            $method === 'POST' && preg_match('#^/f/([a-z0-9-]+)$#', $path, $m) === 1 => $this->publicSubmit($m[1], false),
            $method === 'GET' && preg_match('#^/f/([a-z0-9-]+)/thanks$#', $path, $m) === 1 => $this->thanks($m[1]),

            $method === 'GET' && preg_match('#^/api/forms/([a-z0-9-]+)$#', $path, $m) === 1 => $this->apiFormMeta($m[1]),
            $method === 'POST' && preg_match('#^/api/forms/([a-z0-9-]+)/submit$#', $path, $m) === 1 => $this->publicSubmit($m[1], true),

            default => str_starts_with($path, '/api/')
                ? Response::json(404, ['error' => 'Not found'])
                : Response::html($this->view->render('errors/404', ['title' => 'Not found']), 404),
        };
    }

    private function home(): void
    {
        Response::html($this->view->render('home', [
            'title' => 'Form Builder',
            'loggedIn' => Auth::check(),
        ]));
    }

    private function health(): void
    {
        Response::json(200, [
            'status' => 'ok',
            'database' => 'mysql',
            'app' => Config::get('APP_NAME', 'Form Builder'),
        ]);
    }

    private function loginForm(): void
    {
        if (Auth::check()) {
            Response::redirect('/admin');
        }

        Response::html($this->view->render('admin/login', [
            'title' => 'Admin login',
            'error' => null,
        ]));
    }

    private function loginSubmit(): void
    {
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::html($this->view->render('admin/login', [
                'title' => 'Admin login',
                'error' => 'Invalid CSRF token. Try again.',
            ]), 400);
            return;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (!Auth::attempt($email, $password)) {
            Response::html($this->view->render('admin/login', [
                'title' => 'Admin login',
                'error' => 'Invalid email or password.',
            ]), 401);
            return;
        }

        Response::redirect('/admin');
    }

    private function logout(): void
    {
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::redirect('/admin');
        }
        Auth::logout();
        Response::redirect('/admin/login');
    }

    private function dashboard(): void
    {
        Auth::requireLogin();
        $forms = $this->forms->allForUser((int) Auth::id());
        Response::html($this->view->render('admin/dashboard', [
            'title' => 'Dashboard',
            'forms' => $forms,
            'email' => Auth::email(),
        ]));
    }

    private function formEditor(?int $id): void
    {
        Auth::requireLogin();
        $form = null;
        $fields = [
            ['name' => 'full_name', 'label' => 'Full name', 'type' => 'text', 'required' => true],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
            ['name' => 'message', 'label' => 'Message', 'type' => 'textarea', 'required' => false],
        ];

        if ($id !== null) {
            $form = $this->forms->findById($id);
            if (!$form || (int) $form['user_id'] !== Auth::id()) {
                Response::redirect('/admin');
            }
            $fields = FormRepository::decodeFields((string) $form['fields_json']);
        }

        Response::html($this->view->render('admin/form_edit', [
            'title' => $id ? 'Edit form' : 'New form',
            'form' => $form,
            'fields' => $fields,
            'error' => null,
        ]));
    }

    private function formSave(?int $id): void
    {
        Auth::requireLogin();
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Response::html($this->view->render('admin/form_edit', [
                'title' => 'Form',
                'form' => $id ? $this->forms->findById($id) : null,
                'fields' => $this->validator->parseFieldDefinitions($_POST),
                'error' => 'Invalid CSRF token.',
            ]), 400);
            return;
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        $slug = trim((string) ($_POST['slug'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $published = !empty($_POST['is_published']);
        $fields = $this->validator->parseFieldDefinitions($_POST);

        if ($title === '' || $fields === []) {
            Response::html($this->view->render('admin/form_edit', [
                'title' => $id ? 'Edit form' : 'New form',
                'form' => $id ? $this->forms->findById($id) : ['title' => $title, 'slug' => $slug, 'description' => $description, 'is_published' => $published],
                'fields' => $fields,
                'error' => 'Title and at least one field are required.',
            ]), 422);
            return;
        }

        if ($slug === '') {
            $slug = FormRepository::slugify($title);
        } else {
            $slug = FormRepository::slugify($slug);
        }

        $userId = (int) Auth::id();

        try {
            if ($id === null) {
                $newId = $this->forms->create($userId, $title, $slug, $description, $fields, $published);
                Response::redirect('/admin/forms/' . $newId . '/edit');
            }

            $existing = $this->forms->findById($id);
            if (!$existing || (int) $existing['user_id'] !== $userId) {
                Response::redirect('/admin');
            }

            $this->forms->update($id, $userId, $title, $slug, $description, $fields, $published);
            Response::redirect('/admin/forms/' . $id . '/edit');
        } catch (\PDOException $e) {
            Response::html($this->view->render('admin/form_edit', [
                'title' => $id ? 'Edit form' : 'New form',
                'form' => ['title' => $title, 'slug' => $slug, 'description' => $description, 'is_published' => $published],
                'fields' => $fields,
                'error' => 'Could not save form. Slug may already be in use.',
            ]), 409);
        }
    }

    private function formDelete(int $id): void
    {
        Auth::requireLogin();
        if (Csrf::validate($_POST['_csrf'] ?? null)) {
            $this->forms->delete($id, (int) Auth::id());
        }
        Response::redirect('/admin');
    }

    private function inbox(int $formId): void
    {
        Auth::requireLogin();
        $form = $this->forms->findById($formId);
        if (!$form || (int) $form['user_id'] !== Auth::id()) {
            Response::redirect('/admin');
        }

        $fields = FormRepository::decodeFields((string) $form['fields_json']);
        $rows = $this->submissions->forForm($formId);

        Response::html($this->view->render('admin/submissions', [
            'title' => 'Submissions · ' . $form['title'],
            'form' => $form,
            'fields' => $fields,
            'submissions' => $rows,
        ]));
    }

    private function exportCsv(int $formId): void
    {
        Auth::requireLogin();
        $form = $this->forms->findById($formId);
        if (!$form || (int) $form['user_id'] !== Auth::id()) {
            Response::redirect('/admin');
        }

        $fields = FormRepository::decodeFields((string) $form['fields_json']);
        $rows = $this->submissions->forForm($formId);
        $csv = (new CsvExporter())->export($fields, $rows);
        $filename = ($form['slug'] ?? 'form') . '-submissions.csv';
        Response::download($filename, $csv, 'text/csv; charset=utf-8');
    }

    private function publicForm(string $slug): void
    {
        $form = $this->forms->findBySlug($slug);
        if (!$form || !(int) $form['is_published']) {
            Response::html($this->view->render('errors/404', ['title' => 'Form not found']), 404);
            return;
        }

        Response::html($this->view->render('public/form', [
            'title' => $form['title'],
            'form' => $form,
            'fields' => FormRepository::decodeFields((string) $form['fields_json']),
            'errors' => [],
            'old' => [],
        ], 'public_layout'));
    }

    private function thanks(string $slug): void
    {
        $form = $this->forms->findBySlug($slug);
        if (!$form) {
            Response::html($this->view->render('errors/404', ['title' => 'Form not found']), 404);
            return;
        }

        Response::html($this->view->render('public/thanks', [
            'title' => 'Thank you',
            'form' => $form,
        ], 'public_layout'));
    }

    private function apiFormMeta(string $slug): void
    {
        $form = $this->forms->findBySlug($slug);
        if (!$form || !(int) $form['is_published']) {
            Response::json(404, ['error' => 'Form not found']);
            return;
        }

        Response::json(200, [
            'slug' => $form['slug'],
            'title' => $form['title'],
            'description' => $form['description'],
            'fields' => FormRepository::decodeFields((string) $form['fields_json']),
            'submit_url' => '/api/forms/' . $form['slug'] . '/submit',
        ]);
    }

    private function publicSubmit(string $slug, bool $json): void
    {
        $form = $this->forms->findBySlug($slug);
        if (!$form || !(int) $form['is_published']) {
            $json
                ? Response::json(404, ['error' => 'Form not found'])
                : Response::html($this->view->render('errors/404', ['title' => 'Form not found']), 404);
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $rate = $this->limiter->hit('submit:' . $ip . ':' . $slug);
        header('X-RateLimit-Limit: ' . $rate['limit']);
        header('X-RateLimit-Remaining: ' . $rate['remaining']);

        if (!$rate['allowed']) {
            header('Retry-After: ' . $rate['reset']);
            if ($json) {
                Response::json(429, ['error' => 'Rate limit exceeded', 'retry_after' => $rate['reset']]);
            } else {
                Response::html($this->view->render('public/form', [
                    'title' => $form['title'],
                    'form' => $form,
                    'fields' => FormRepository::decodeFields((string) $form['fields_json']),
                    'errors' => ['_form' => 'Too many submissions. Please wait a minute and try again.'],
                    'old' => [],
                ], 'public_layout'), 429);
            }
            return;
        }

        $input = $json ? $this->jsonBody() : $_POST;

        if (!$json && !Csrf::validate(is_string($input['_csrf'] ?? null) ? $input['_csrf'] : null)) {
            Response::html($this->view->render('public/form', [
                'title' => $form['title'],
                'form' => $form,
                'fields' => FormRepository::decodeFields((string) $form['fields_json']),
                'errors' => ['_form' => 'Invalid session token. Reload the page and try again.'],
                'old' => $input,
            ], 'public_layout'), 400);
            return;
        }

        if (Honeypot::isSpam($input)) {
            // Pretend success so bots do not retry cleverly.
            if ($json) {
                Response::json(201, ['ok' => true, 'id' => 0]);
            } else {
                Response::redirect('/f/' . $slug . '/thanks');
            }
            return;
        }

        $fields = FormRepository::decodeFields((string) $form['fields_json']);
        $result = $this->validator->validate($fields, $input);

        if (!$result['ok']) {
            if ($json) {
                Response::json(422, ['error' => 'Validation failed', 'errors' => $result['errors']]);
            } else {
                Response::html($this->view->render('public/form', [
                    'title' => $form['title'],
                    'form' => $form,
                    'fields' => $fields,
                    'errors' => $result['errors'],
                    'old' => $input,
                ], 'public_layout'), 422);
            }
            return;
        }

        $id = $this->submissions->create(
            (int) $form['id'],
            $result['data'],
            is_string($ip) ? $ip : null,
            isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : null
        );

        if ($json) {
            Response::json(201, ['ok' => true, 'id' => $id]);
            return;
        }

        Response::redirect('/f/' . $slug . '/thanks');
    }

    /** @return array<string, mixed> */
    private function jsonBody(): array
    {
        $data = json_decode((string) file_get_contents('php://input'), true);
        return is_array($data) ? $data : [];
    }
}
