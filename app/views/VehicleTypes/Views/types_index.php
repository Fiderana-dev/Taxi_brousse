<?php
$title = 'Types de voitures — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$types = isset($types) && is_array($types) ? $types : [];
$archives = isset($archives) && $archives === true;
$success = isset($success) && is_string($success) ? $success : '';
$error = isset($error) && is_string($error) ? $error : '';
$csrf = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
ob_start();
?>
<section class="card">
    <h1>Types de voitures</h1>
    <?php if ($success !== ''): ?><p role="status"><span aria-hidden="true">✔</span> <?= $escape($success) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p role="alert"><span aria-hidden="true">⚠</span> <?= $escape($error) ?></p><?php endif; ?>
    <p class="actions">
        <a class="btn btn--primary" href="<?= $escape($base_url) ?>admin/types/nouveau">Ajouter un type</a>
        <a class="filter-pill<?= $archives ? ' is-active' : '' ?>" href="<?= $escape($base_url) ?>admin/types?archives=1">Archivés</a>
        <a class="filter-pill<?= !$archives ? ' is-active' : '' ?>" href="<?= $escape($base_url) ?>admin/types">Actifs</a>
    </p>
    <?php if ($types === []): ?>
        <div class="empty-state"><strong><?= $archives ? 'Aucune catégorie archivée.' : 'Aucune catégorie active.' ?></strong> Créez une catégorie ou consultez les archives.</div>
    <?php else: ?>
        <div class="table-scroll">
        <table>
            <thead><tr><th>ID</th><th>Nom</th><th>Places</th><th>Véhicules</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($types as $type): ?>
                <tr>
                    <td><?= (int) $type['id_type_voiture'] ?></td>
                    <td><?= $escape((string) $type['libele']) ?></td>
                    <td><?= (int) $type['nombre_place_voiture'] ?></td>
                    <td><?= (int) $type['nombre_voitures'] ?></td>
                    <td class="actions">
                        <a href="<?= $escape($base_url) ?>admin/types/<?= (int) $type['id_type_voiture'] ?>">Détails</a>
                        <?php if ($archives): ?>
                            <form method="post" action="<?= $escape($base_url) ?>admin/types/<?= (int) $type['id_type_voiture'] ?>/restaurer">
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
