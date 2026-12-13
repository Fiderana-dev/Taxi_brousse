<?php

$title = 'Journal des actions — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$actions = isset($actions) && is_array($actions) ? $actions : [];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

ob_start();
?>
<section class="card">
    <h1>Journal des actions sensibles</h1>
    <p>Connexions, réinitialisations, vérifications, changements de statut et suppressions (100 dernières entrées).</p>

    <?php if ($actions === []): ?>
        <p class="meta">Aucune action enregistrée.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Date</th><th>Action</th><th>Cible</th><th>Utilisateur</th><th>Détails</th></tr>
            </thead>
            <tbody>
            <?php foreach ($actions as $action): ?>
                <tr>
                    <td><?= $escape((string) ($action['created_at'] ?? '')) ?></td>
                    <td><?= $escape((string) ($action['action'] ?? '')) ?></td>
                    <td><?= $escape((string) ($action['cible'] ?? '')) ?></td>
                    <td><?= $escape((string) ($action['nom_utilisateur'] ?? ($action['id_utilisateur'] ?? '—'))) ?></td>
                    <td><?= $escape((string) ($action['details'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/../layout.php';
