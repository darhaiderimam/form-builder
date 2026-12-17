<section class="hero">
    <p class="badge">PHP · MySQL · Docker</p>
    <h1>Build forms. Collect answers. Export CSV.</h1>
    <p class="muted">Admin-managed forms with public pages, a JSON submit endpoint, spam protection, and a submissions inbox.</p>
    <div class="actions" style="margin-top:1.25rem">
        <?php if (!empty($loggedIn)): ?>
            <a class="btn" href="/admin">Open dashboard</a>
        <?php else: ?>
            <a class="btn" href="/admin/login">Admin login</a>
        <?php endif; ?>
        <a class="btn secondary" href="/openapi.yaml">OpenAPI spec</a>
    </div>
</section>

<section class="card" style="margin-top:1.5rem">
    <h2>What you get</h2>
    <ul class="muted">
        <li>Create and publish forms with text, email, textarea, number, select, radio and checkbox fields</li>
        <li>Public page at <code>/f/{slug}</code> plus JSON API at <code>/api/forms/{slug}/submit</code></li>
        <li>Submissions inbox and one-click CSV export</li>
        <li>CSRF, honeypot and per-IP rate limiting against spam</li>
    </ul>
</section>
