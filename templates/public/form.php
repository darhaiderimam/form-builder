<?php
use App\Security\Csrf;
use App\Security\Honeypot;

$errors = $errors ?? [];
$old = $old ?? [];
?>
<section class="card">
    <h1><?= htmlspecialchars($form['title'], ENT_QUOTES, 'UTF-8') ?></h1>
    <?php if (!empty($form['description'])): ?>
        <p class="muted"><?= nl2br(htmlspecialchars((string) $form['description'], ENT_QUOTES, 'UTF-8')) ?></p>
    <?php endif; ?>

    <?php if (!empty($errors['_form'])): ?>
        <div class="error"><?= htmlspecialchars($errors['_form'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="post" action="/f/<?= htmlspecialchars($form['slug'], ENT_QUOTES, 'UTF-8') ?>" novalidate>
        <?= Csrf::field() ?>
        <?= Honeypot::field() ?>

        <?php foreach ($fields as $field): ?>
            <?php
            $name = $field['name'];
            $value = $old[$name] ?? '';
            $err = $errors[$name] ?? null;
            ?>
            <div class="field">
                <label>
                    <?= htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8') ?>
                    <?= !empty($field['required']) ? '*' : '' ?>
                </label>

                <?php if (($field['type'] ?? 'text') === 'textarea'): ?>
                    <textarea name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" <?= !empty($field['required']) ? 'required' : '' ?>><?= htmlspecialchars(is_string($value) ? $value : '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <?php elseif (($field['type'] ?? '') === 'select'): ?>
                    <select name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" <?= !empty($field['required']) ? 'required' : '' ?>>
                        <option value="">Select…</option>
                        <?php foreach ($field['options'] ?? [] as $option): ?>
                            <option value="<?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>" <?= $value === $option ? 'selected' : '' ?>><?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php elseif (($field['type'] ?? '') === 'radio'): ?>
                    <?php foreach ($field['options'] ?? [] as $option): ?>
                        <label style="font-weight:500;margin:0.35rem 0">
                            <input type="radio" name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>" <?= $value === $option ? 'checked' : '' ?>>
                            <?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>
                        </label>
                    <?php endforeach; ?>
                <?php elseif (($field['type'] ?? '') === 'checkbox'): ?>
                    <?php $selected = is_array($value) ? $value : []; ?>
                    <?php foreach ($field['options'] ?? [] as $option): ?>
                        <label style="font-weight:500;margin:0.35rem 0">
                            <input type="checkbox" name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>[]" value="<?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($option, $selected, true) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>
                        </label>
                    <?php endforeach; ?>
                <?php else: ?>
                    <input
                        type="<?= htmlspecialchars($field['type'] === 'number' ? 'number' : ($field['type'] === 'email' ? 'email' : 'text'), ENT_QUOTES, 'UTF-8') ?>"
                        name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8') ?>"
                        <?= !empty($field['required']) ? 'required' : '' ?>
                    >
                <?php endif; ?>

                <?php if ($err): ?>
                    <div class="error" style="margin-top:0.5rem"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <button class="btn" type="submit">Submit</button>
    </form>
</section>
