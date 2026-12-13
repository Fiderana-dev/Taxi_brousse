<?php
$title = 'Gestion des trajets — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$trajets = isset($trajets) && is_array($trajets) ? $trajets : [];
$archives = isset($archives) && $archives === true;
$success = isset($success) && is_string($success) ? $success : '';
$error = isset($error) && is_string($error) ? $error : '';
$csrf = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
ob_start();
?>
<section class="card">
    <h1>Gestion des trajets</h1>
    <?php if ($success !== ''): ?><p role="status"><span aria-hidden="true">✔</span> <?= $escape($success) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p role="alert"><span aria-hidden="true">⚠</span> <?= $escape($error) ?></p><?php endif; ?>
    <p class="actions">
        <a class="btn btn--primary" href="<?= $escape($base_url) ?>admin/trajets/nouveau">Ajouter un trajet</a>
        <a class="filter-pill<?= $archives ? ' is-active' : '' ?>" href="<?= $escape($base_url) ?>admin/trajets?archives=1">Archivés</a>
        <a class="filter-pill<?= !$archives ? ' is-active' : '' ?>" href="<?= $escape($base_url) ?>admin/trajets">Actifs</a>
    </p>
    <?php if ($trajets === []): ?>
        <div class="empty-state"><strong><?= $archives ? 'Aucun trajet archivé.' : 'Aucun trajet actif.' ?></strong> Créez un trajet ou consultez les archives.</div>
    <?php else: ?>
        <div class="table-scroll">
        <table>
            <thead><tr><th>ID</th><th>Départ</th><th>Destination</th><th>Distance</th><th>Tarif actuel</th><th>Départs</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($trajets as $trajet): ?>
                <tr>
                    <td><?= (int) $trajet['id_trajet'] ?></td>
                    <td><?= $escape((string) $trajet['gare_depart']) ?></td>
                    <td><?= $escape((string) $trajet['gare_arrivee']) ?></td>
                    <td><?= $escape((string) $trajet['distance']) ?> km</td>
                    <td><?= $trajet['tarif_actuel'] === null ? '—' : $escape(number_format((float) $trajet['tarif_actuel'], 0, ',', ' ')) . ' Ar' ?></td>
                    <td><?= (int) $trajet['nombre_departs'] ?></td>
                    <td class="actions">
                        <a href="<?= $escape($base_url) ?>admin/trajets/<?= (int) $trajet['id_trajet'] ?>">Détails</a>
                        <?php if ($archives): ?>
                            <form method="post" action="<?= $escape($base_url) ?>admin/trajets/<?= (int) $trajet['id_trajet'] ?>/restaurer">
                                <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
                                <button class="btn btn--quiet" type="submit"><span class="button-label">Restaurer</span></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</section>
<?php $content = (string) ob_get_clean(); require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php'; ?>
