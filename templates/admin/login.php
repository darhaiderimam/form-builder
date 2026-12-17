<?php use App\Security\Csrf; ?>
<section class="card" style="max-width:420px;margin:2rem auto">
    <h1>Admin login</h1>
    <p class="muted">Default credentials come from <code>.env</code> (<code>ADMIN_EMAIL</code> / <code>ADMIN_PASSWORD</code>).</p>
    <?php if (!empty($error)): ?>
        <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <form method="post" action="/admin/login">
        <?= Csrf::field() ?>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" required autocomplete="username">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password">
        </div>
        <button class="btn" type="submit">Sign in</button>
    </form>
</section>
