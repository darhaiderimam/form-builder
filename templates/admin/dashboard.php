<?php use App\Security\Csrf; ?>
<div class="actions" style="justify-content:space-between;margin-bottom:1rem">
    <div>
        <h1 style="margin-bottom:0.25rem">Your forms</h1>
        <p class="muted" style="margin:0">Signed in as <?= htmlspecialchars((string) $email, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <a class="btn" href="/admin/forms/new">New form</a>
</div>

<?php if ($forms === []): ?>
    <section class="card">
        <p class="muted">No forms yet. Create one to get a public URL and JSON endpoint.</p>
        <a class="btn" href="/admin/forms/new">Create your first form</a>
    </section>
<?php else: ?>
    <section class="card">
        <table>
            <thead>
            <tr>
                <th>Title</th>
                <th>Slug</th>
                <th>Status</th>
                <th>Submissions</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($forms as $form): ?>
                <tr>
                    <td><?= htmlspecialchars($form['title'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><a href="/f/<?= htmlspecialchars($form['slug'], ENT_QUOTES, 'UTF-8') ?>" target="_blank">/f/<?= htmlspecialchars($form['slug'], ENT_QUOTES, 'UTF-8') ?></a></td>
                    <td><?= (int) $form['is_published'] ? 'Published' : 'Draft' ?></td>
                    <td><?= (int) $form['submission_count'] ?></td>
                    <td class="actions">
                        <a class="btn secondary" href="/admin/forms/<?= (int) $form['id'] ?>/edit">Edit</a>
                        <a class="btn secondary" href="/admin/forms/<?= (int) $form['id'] ?>/submissions">Inbox</a>
                        <form method="post" action="/admin/forms/<?= (int) $form['id'] ?>/delete" onsubmit="return confirm('Delete this form and all submissions?')">
                            <?= Csrf::field() ?>
                            <button class="btn danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>
