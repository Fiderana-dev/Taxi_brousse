<?php

$title = 'Mes réservations — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$reservations = isset($reservations) && is_array($reservations) ? $reservations : [];
$statuts = isset($statuts) && is_array($statuts) ? $statuts : [];
$statut = isset($statut) && is_string($statut) ? $statut : '';
$date = isset($date) && is_string($date) ? $date : '';
$sort = isset($sort) && is_string($sort) ? $sort : 'recent';
$totalConfirme = isset($total_confirme) && is_numeric($total_confirme) ? (float) $total_confirme : 0.0;
$success = isset($success) && is_string($success) ? $success : '';
$error = isset($error) && is_string($error) ? $error : '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$statusClass = static function (string $value): string {
    if ($value === 'confirmée') return 'badge--ok';
    if ($value === 'en attente') return 'badge--wait';
    if ($value === 'annulée' || $value === 'expirée') return 'badge--off';
    return '';
};

ob_start();
?>
<section class="card">
    <h1>Mes réservations</h1>
    <?php if ($error !== ''): ?><p role="alert"><span aria-hidden="true">⚠</span> <?= $escape($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p role="status"><span aria-hidden="true">✔</span> <?= $escape($success) ?></p><?php endif; ?>

    <form class="filters" method="get" action="<?= $escape($base_url . 'mes-reservations') ?>">
        <div>
            <label for="mr-statut">Statut</label>
            <select id="mr-statut" name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach ($statuts as $item): ?>
                    <option value="<?= $escape((string) $item) ?>"<?= $item === $statut ? ' selected' : '' ?>><?= $escape((string) $item) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="mr-date">Date de réservation</label>
            <input id="mr-date" type="date" name="date" value="<?= $escape($date) ?>">
        </div>
        <div>
            <label for="mr-tri">Tri</label>
            <select id="mr-tri" name="tri">
                <option value="recent"<?= $sort === 'recent' ? ' selected' : '' ?>>Plus récentes</option>
                <option value="ancien"<?= $sort === 'ancien' ? ' selected' : '' ?>>Plus anciennes</option>
                <option value="montant"<?= $sort === 'montant' ? ' selected' : '' ?>>Montant décroissant</option>
                <option value="statut"<?= $sort === 'statut' ? ' selected' : '' ?>>Statut</option>
            </select>
        </div>
        <button class="btn btn--secondary" type="submit"><span class="button-label">Appliquer</span></button>
    </form>

    <?php if ($reservations === []): ?>
        <div class="empty-state">
            <strong>Aucune réservation à afficher.</strong>
            Modifiez les filtres ou <a href="<?= $escape($base_url . 'reservation') ?>">réservez une place</a>.
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <thead><tr><th>N°</th><th>Trajet</th><th>Départ</th><th>Places</th><th>Statut</th><th>Montant</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <td><?= (int) $reservation['id_reservation'] ?></td>
                        <td><?= $escape(App\Model\Trajet::cityName((string) $reservation['gare_depart'])) ?> → <?= $escape(App\Model\Trajet::cityName((string) $reservation['gare_arrivee'])) ?></td>
                        <td><?= $escape((string) $reservation['date_depart']) ?></td>
                        <td><?= (int) $reservation['nombre_place_reservation'] ?></td>
                        <td><span class="badge <?= $statusClass((string) $reservation['statut_reservation']) ?>"><?= $escape((string) $reservation['statut_reservation']) ?></span></td>
                        <td><?= $escape(number_format((float) $reservation['montant_reservation'], 0, ',', ' ')) ?> Ar</td>
                        <td><a href="<?= $escape($base_url . 'mes-reservations/' . (int) $reservation['id_reservation']) ?>">Détail</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><th colspan="5">Total confirmé (lignes affichées)</th><th colspan="2"><?= $escape(number_format($totalConfirme, 0, ',', ' ')) ?> Ar</th></tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/../layout.php';
