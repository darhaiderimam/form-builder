<?php
/** @var string $content */
/** @var string $title */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Form', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="wrap">
    <nav class="nav">
        <a class="brand" href="/">Form Builder</a>
    </nav>
    <?= $content ?>
</div>
</body>
</html>
