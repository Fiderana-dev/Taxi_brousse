<?php
$title = 'Détails du type de voiture — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$type = isset($type) && is_array($type) ? $type : [];
$voitures = isset($voitures) && is_array($voitures) ? $voitures : [];
$error = isset($error) && is_string($error) ? $error : '';
$success = isset($success) && is_string($success) ? $success : '';
$csrf = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$archived = isset($type['deleted_at']) && $type['deleted_at'] !== null && $type['deleted_at'] !== '';
$id = (int) ($type['id_type_voiture'] ?? 0);
ob_start();
?>
<section class="card">
    <h1><?= $escape((string) ($type['libele'] ?? '')) ?> <?= $archived ? '<span class="badge badge--off">archivé</span>' : '' ?></h1>
    <?php if ($error !== ''): ?><p role="alert"><span aria-hidden="true">⚠</span> <?= $escape($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p role="status"><span aria-hidden="true">✔</span> <?= $escape($success) ?></p><?php endif; ?>
    <p><strong>Capacité :</strong> <?= (int) ($type['nombre_place_voiture'] ?? 0) ?> places</p>
    <p><strong>Nombre de véhicules :</strong> <?= (int) ($type['nombre_voitures'] ?? 0) ?></p>
    <?php if (!$archived): ?><p><a class="btn btn--secondary" href="<?= $escape($base_url) ?>admin/types/<?= $id ?>/modifier">Modifier</a></p><?php endif; ?>
    <h2>Véhicules associés</h2>
    <?php if ($voitures === []): ?><div class="empty-state"><strong>Aucun véhicule associé.</strong> La suppression définitive sera possible.</div><?php else: ?><table><thead><tr><th>ID</th><th>Numéro</th></tr></thead><tbody><?php foreach ($voitures as $voiture): ?><tr><td><?= (int) $voiture['id_voiture'] ?></td><td><?= $escape((string) $voiture['num_voiture']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>

    <div class="actions">
        <a class="btn btn--secondary" href="<?= $escape($base_url) ?>admin/types">Retour à la liste</a>
        <?php if (!$archived): ?>
            <form method="post" action="<?= $escape($base_url) ?>admin/types/<?= $id ?>/supprimer"
                  onsubmit="return confirm('Archiver cette catégorie ? Ses véhicules restent inchangés.');">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
                <button class="btn btn--quiet" type="submit"><span class="button-label">Archiver (suppression logique)</span></button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= $escape($base_url) ?>admin/types/<?= $id ?>/restaurer">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
                <button class="btn btn--secondary" type="submit"><span class="button-label">Restaurer</span></button>
            </form>
        <?php endif; ?>
        <form method="post" action="<?= $escape($base_url) ?>admin/types/<?= $id ?>/supprimer-definitif"
              onsubmit="return confirm('SUPPRESSION DÉFINITIVE de la catégorie ? Continuer ?');">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
            <button class="btn btn--danger" type="submit"><span class="button-label">Supprimer définitivement</span></button>
        </form>
    </div>
</section>
<?php $content = (string) ob_get_clean(); require __DIR__ . '/../../layout.php'; ?>
