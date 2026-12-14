<?php

$title = 'Corbeille — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$items = isset($items) && is_array($items) ? $items : [];
$csrf = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

ob_start();
?>
<section class="card">
    <h1>Corbeille</h1>
    <p>Les éléments supprimés restent récupérables. Restaurer un élément ne restaure pas automatiquement ses données liées.</p>

    <?php if ($items === []): ?>
        <div class="empty-state"><strong>La corbeille est vide.</strong></div>
    <?php else: ?>
        <table>
            <thead><tr><th>Type</th><th>Élément</th><th>Supprimé le</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= $escape((string) $item['type']) ?></td>
                    <td><?= $escape((string) $item['label']) ?></td>
                    <td><?= $escape((string) $item['deleted_at']) ?></td>
                    <td>
                        <form method="post" action="<?= $escape($base_url . 'admin/corbeille/restaurer') ?>" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
                            <input type="hidden" name="type" value="<?= $escape((string) $item['type']) ?>">
                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                            <button class="btn btn--secondary" type="submit">Restaurer</button>
                        </form>
                        <form method="post" action="<?= $escape($base_url . 'admin/corbeille/supprimer-definitif') ?>" style="display:inline" onsubmit="return confirm('Supprimer définitivement cet élément ? Cette action est irréversible.')">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
                            <input type="hidden" name="type" value="<?= $escape((string) $item['type']) ?>">
                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                            <button class="btn btn--danger" type="submit">Supprimer définitivement</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach;
            ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/../layout.php';
