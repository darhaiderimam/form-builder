<section class="actions" style="justify-content:space-between;margin-bottom:1rem">
    <div>
        <h1 style="margin-bottom:0.25rem">Inbox</h1>
        <p class="muted" style="margin:0"><?= htmlspecialchars($form['title'], ENT_QUOTES, 'UTF-8') ?> · <?= count($submissions) ?> submission(s)</p>
    </div>
    <div class="actions">
        <a class="btn secondary" href="/admin/forms/<?= (int) $form['id'] ?>/edit">Edit form</a>
        <a class="btn" href="/admin/forms/<?= (int) $form['id'] ?>/export.csv">Export CSV</a>
    </div>
</section>

<section class="card">
    <?php if ($submissions === []): ?>
        <p class="muted">No submissions yet. Share <a href="/f/<?= htmlspecialchars($form['slug'], ENT_QUOTES, 'UTF-8') ?>">/f/<?= htmlspecialchars($form['slug'], ENT_QUOTES, 'UTF-8') ?></a>.</p>
    <?php else: ?>
        <div style="overflow-x:auto">
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Submitted</th>
                    <?php foreach ($fields as $field): ?>
                        <th><?= htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8') ?></th>
                    <?php endforeach; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($submissions as $row): ?>
                    <?php
                    $payload = json_decode((string) $row['payload_json'], true);
                    if (!is_array($payload)) {
                        $payload = [];
                    }
                    ?>
                    <tr>
                        <td><?= (int) $row['id'] ?></td>
                        <td><?= htmlspecialchars((string) $row['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                        <?php foreach ($fields as $field): ?>
                            <?php
                            $value = $payload[$field['name']] ?? '';
                            if (is_array($value)) {
                                $value = implode(', ', $value);
                            }
                            ?>
                            <td><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
