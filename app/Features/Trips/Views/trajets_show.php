<?php
$title = 'Détails du trajet — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$trajet = isset($trajet) && is_array($trajet) ? $trajet : [];
$tarifs = isset($tarifs) && is_array($tarifs) ? $tarifs : [];
$departs = isset($departs) && is_array($departs) ? $departs : [];
$error = isset($error) && is_string($error) ? $error : '';
$success = isset($success) && is_string($success) ? $success : '';
$csrf = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$archived = isset($trajet['deleted_at']) && $trajet['deleted_at'] !== null && $trajet['deleted_at'] !== '';
$id = (int) ($trajet['id_trajet'] ?? 0);
ob_start();
?>
<section class="card">
    <h1>Trajet #<?= $id ?> <?= $archived ? '<span class="badge badge--off">archivé</span>' : '' ?></h1>
    <?php if ($error !== ''): ?><p role="alert"><span aria-hidden="true">⚠</span> <?= $escape($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p role="status"><span aria-hidden="true">✔</span> <?= $escape($success) ?></p><?php endif; ?>
    <p><strong>Départ :</strong> <?= $escape((string) $trajet['gare_depart']) ?></p>
    <p><strong>Destination :</strong> <?= $escape((string) $trajet['gare_arrivee']) ?></p>
    <p><strong>Distance :</strong> <?= $escape((string) $trajet['distance']) ?> km</p>
    <p><strong>Tarif actuel :</strong> <?= $trajet['tarif_actuel'] === null ? '—' : $escape(number_format((float) $trajet['tarif_actuel'], 0, ',', ' ')) . ' Ar' ?></p>
    <?php if (!$archived): ?>
        <p class="actions"><a class="btn btn--secondary" href="<?= $escape($base_url) ?>admin/trajets/<?= $id ?>/modifier">Modifier</a></p>
    <?php endif; ?>
    <h2>Historique des tarifs</h2>
    <?php if ($tarifs === []): ?><p>Aucun tarif enregistré.</p><?php else: ?><table><thead><tr><th>Tarif</th><th>Date</th></tr></thead><tbody><?php foreach ($tarifs as $tarif): ?><tr><td><?= $escape(number_format((float) $tarif['frais_trajet'], 0, ',', ' ')) ?> Ar</td><td><?= $escape((string) $tarif['date_frais']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
    <h2>Départs associés</h2>
    <?php if ($departs === []): ?><p>Aucun départ associé.</p><?php else: ?><table><thead><tr><th>Date</th><th>Statut</th><th>Véhicule</th><th>Type</th></tr></thead><tbody><?php foreach ($departs as $depart): ?><tr><td><?= $escape((string) $depart['date_depart']) ?></td><td><?= $escape((string) $depart['statut_depart']) ?></td><td><?= $escape((string) $depart['num_voiture']) ?></td><td><?= $escape((string) $depart['type_voiture']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>

    <div class="actions">
        <a class="btn btn--secondary" href="<?= $escape($base_url) ?>admin/trajets">Retour à la liste</a>
        <?php if (!$archived): ?>
            <form method="post" action="<?= $escape($base_url) ?>admin/trajets/<?= $id ?>/supprimer"
                  onsubmit="return confirm('Archiver ce trajet ? Il restera visible ici mais plus dans les listes.');">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
                <button class="btn btn--quiet" type="submit"><span class="button-label">Archiver (suppression logique)</span></button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= $escape($base_url) ?>admin/trajets/<?= $id ?>/restaurer">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
                <button class="btn btn--secondary" type="submit"><span class="button-label">Restaurer</span></button>
            </form>
        <?php endif; ?>
        <form method="post" action="<?= $escape($base_url) ?>admin/trajets/<?= $id ?>/supprimer-definitif"
              onsubmit="return confirm('SUPPRESSION DÉFINITIVE : le trajet et ses tarifs seront effacés. Continuer ?');">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
            <button class="btn btn--danger" type="submit"><span class="button-label">Supprimer définitivement</span></button>
        </form>
    </div>
</section>
<?php $content = (string) ob_get_clean(); require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php'; ?>
