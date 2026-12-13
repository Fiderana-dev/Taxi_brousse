<?php

$title = 'Détail de la réservation — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$reservation = isset($reservation) && is_array($reservation) ? $reservation : [];
$csrf = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$success = isset($success) && is_string($success) ? $success : '';
$error = isset($error) && is_string($error) ? $error : '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$id = (int) ($reservation['id_reservation'] ?? 0);
$lignes = isset($reservation['lignes']) && is_array($reservation['lignes']) ? $reservation['lignes'] : [];
$statut = (string) ($reservation['statut_reservation'] ?? '');
$statusClass = $statut === 'confirmée' ? 'badge--ok' : ($statut === 'en attente' ? 'badge--wait' : 'badge--off');
$canCancel = in_array($statut, ['en attente', 'confirmée'], true);
$canRemove = in_array($statut, ['annulée', 'expirée'], true);

ob_start();
?>
<section class="card">
    <h1>Réservation n° <?= $id ?></h1>
    <?php if ($error !== ''): ?><p role="alert"><span aria-hidden="true">⚠</span> <?= $escape($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p role="status"><span aria-hidden="true">✔</span> <?= $escape($success) ?></p><?php endif; ?>

    <p>
        Trajet : <strong><?= $escape(App\Model\Trajet::cityName((string) ($reservation['gare_depart'] ?? ''))) ?>
            → <?= $escape(App\Model\Trajet::cityName((string) ($reservation['gare_arrivee'] ?? ''))) ?></strong><br>
        Départ : <?= $escape((string) ($reservation['date_depart'] ?? '')) ?> ·
        Véhicule : <?= $escape((string) ($reservation['num_voiture'] ?? '')) ?><br>
        Réservée le : <?= $escape((string) ($reservation['date_reservation'] ?? '')) ?><br>
        Statut : <span class="badge <?= $statusClass ?>"><?= $escape($statut) ?></span>
    </p>

    <h2>Lignes de la réservation</h2>
    <?php if ($lignes === []): ?>
        <div class="empty-state"><strong>Aucune ligne.</strong> Contactez le gestionnaire.</div>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Place</th><th>Prix unitaire</th></tr></thead>
                <tbody>
                <?php foreach ($lignes as $ligne): ?>
                    <tr>
                        <td>Place n° <?= (int) $ligne['numero_place'] ?></td>
                        <td><?= $escape(number_format((float) $ligne['prix'], 0, ',', ' ')) ?> Ar</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><th>Total (recalculé depuis les lignes)</th><th><?= $escape(number_format((float) ($reservation['total_lignes'] ?? $reservation['montant_reservation']), 0, ',', ' ')) ?> Ar</th></tr></tfoot>
            </table>
        </div>
    <?php endif; ?>

    <?php $history = isset($status_history) && is_array($status_history) ? $status_history : []; ?>
    <?php if ($history !== []): ?>
        <h2>Historique des statuts</h2>
        <table>
            <thead><tr><th>Date</th><th>Ancien statut</th><th>Nouveau statut</th></tr></thead>
            <tbody>
            <?php foreach ($history as $entry): ?>
                <tr>
                    <td><?= $escape((string) ($entry['change_at'] ?? '')) ?></td>
                    <td><?= $escape((string) ($entry['ancien_statut'] ?? '—')) ?></td>
                    <td><?= $escape((string) ($entry['nouveau_statut'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="actions">
        <a class="btn btn--secondary" href="<?= $escape($base_url . 'mes-reservations') ?>">Retour à la liste</a>
        <?php if ($canCancel): ?>
            <form method="post" action="<?= $escape($base_url . 'mes-reservations/' . $id . '/annuler') ?>"
                  onsubmit="return confirm('Annuler cette réservation ? Les places seront libérées.');">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
                <button class="btn btn--danger" type="submit"><span class="button-label">Annuler la réservation</span></button>
            </form>
        <?php endif; ?>
        <?php if ($canRemove): ?>
            <form method="post" action="<?= $escape($base_url . 'mes-reservations/' . $id . '/supprimer') ?>"
                  onsubmit="return confirm('Retirer cette réservation de votre liste ? Les données sont conservées.');">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
                <button class="btn btn--quiet" type="submit"><span class="button-label">Retirer de ma liste</span></button>
            </form>
        <?php endif; ?>
    </div>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/../layout.php';
