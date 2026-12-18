<?php
use App\Auth\Auth;
use App\Security\Csrf;
/** @var string $content */
/** @var string $title */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Form Builder', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="wrap">
    <nav class="nav">
        <a class="brand" href="/">Form Builder</a>
        <div class="actions">
            <?php if (Auth::check()): ?>
                <span class="muted"><?= htmlspecialchars((string) Auth::email(), ENT_QUOTES, 'UTF-8') ?></span>
                <a class="btn secondary" href="/admin">Dashboard</a>
                <form method="post" action="/admin/logout" style="display:inline">
                    <?= Csrf::field() ?>
                    <button class="btn secondary" type="submit">Log out</button>
                </form>
            <?php else: ?>
                <a class="btn" href="/admin/login">Admin login</a>
            <?php endif; ?>
        </div>
    </nav>
    <?= $content ?>
</div>
</body>
</html>
