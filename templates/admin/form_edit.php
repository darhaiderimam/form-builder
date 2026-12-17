<?php
use App\Security\Csrf;
$form = $form ?? null;
$fields = $fields ?? [];
?>
<section class="card">
    <h1><?= $form && isset($form['id']) ? 'Edit form' : 'New form' ?></h1>
    <?php if (!empty($error)): ?>
        <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="post" action="<?= $form && isset($form['id']) ? '/admin/forms/' . (int) $form['id'] : '/admin/forms' ?>">
        <?= Csrf::field() ?>
        <div class="field">
            <label for="title">Title</label>
            <input id="title" type="text" name="title" required value="<?= htmlspecialchars((string) ($form['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="field">
            <label for="slug">Slug (public URL)</label>
            <input id="slug" type="text" name="slug" placeholder="auto-from-title" value="<?= htmlspecialchars((string) ($form['slug'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="field">
            <label for="description">Description</label>
            <textarea id="description" name="description"><?= htmlspecialchars((string) ($form['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>
        <div class="field">
            <label><input type="checkbox" name="is_published" value="1" <?= !isset($form['is_published']) || (int) ($form['is_published'] ?? 1) ? 'checked' : '' ?>> Published</label>
        </div>

        <h2>Fields</h2>
        <p class="muted">For select / radio / checkbox, put comma-separated options in the Options column.</p>
        <div id="fields">
            <?php foreach ($fields as $i => $field): ?>
                <div class="field-row">
                    <div>
                        <label>Label</label>
                        <input type="text" name="field_label[]" value="<?= htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div>
                        <label>Type</label>
                        <select name="field_type[]">
                            <?php foreach (['text','email','textarea','number','select','radio','checkbox'] as $type): ?>
                                <option value="<?= $type ?>" <?= ($field['type'] ?? '') === $type ? 'selected' : '' ?>><?= $type ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Options</label>
                        <input type="text" name="field_options[]" value="<?= htmlspecialchars(isset($field['options']) ? implode(', ', $field['options']) : '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div>
                        <label><input type="checkbox" name="field_required[<?= (int) $i ?>]" value="1" <?= !empty($field['required']) ? 'checked' : '' ?>> Required</label>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <button class="btn secondary" type="button" id="add-field" style="margin-bottom:1rem">Add field</button>

        <div class="actions" style="margin-top:1rem">
            <button class="btn" type="submit">Save form</button>
            <a class="btn secondary" href="/admin">Cancel</a>
            <?php if ($form && isset($form['slug'])): ?>
                <a class="btn secondary" href="/f/<?= htmlspecialchars($form['slug'], ENT_QUOTES, 'UTF-8') ?>" target="_blank">Open public page</a>
                <a class="btn secondary" href="/admin/forms/<?= (int) $form['id'] ?>/submissions">Inbox</a>
            <?php endif; ?>
        </div>
    </form>
</section>
<script>
(() => {
  const fields = document.getElementById('fields');
  const addBtn = document.getElementById('add-field');
  if (!fields || !addBtn) return;

  addBtn.addEventListener('click', () => {
    const index = fields.querySelectorAll('.field-row').length;
    const row = document.createElement('div');
    row.className = 'field-row';
    row.innerHTML = `
      <div><label>Label</label><input type="text" name="field_label[]" required></div>
      <div><label>Type</label>
        <select name="field_type[]">
          <option value="text">text</option>
          <option value="email">email</option>
          <option value="textarea">textarea</option>
          <option value="number">number</option>
          <option value="select">select</option>
          <option value="radio">radio</option>
          <option value="checkbox">checkbox</option>
        </select>
      </div>
      <div><label>Options</label><input type="text" name="field_options[]" placeholder="A, B, C"></div>
      <div><label><input type="checkbox" name="field_required[${index}]" value="1"> Required</label></div>
    `;
    fields.appendChild(row);
  });
})();
</script>
