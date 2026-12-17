<section class="card">
    <div class="ok">Thanks — your response was saved.</div>
    <h1>Submission received</h1>
    <p class="muted">We got your answers for <strong><?= htmlspecialchars($form['title'], ENT_QUOTES, 'UTF-8') ?></strong>.</p>
    <a class="btn secondary" href="/f/<?= htmlspecialchars($form['slug'], ENT_QUOTES, 'UTF-8') ?>">Submit another</a>
</section>
