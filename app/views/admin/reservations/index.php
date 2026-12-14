<?php

$title = 'Suivi des réservations — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$csp_nonce = isset($csp_nonce) && is_string($csp_nonce) ? $csp_nonce : '';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$reservations = isset($reservations) && is_array($reservations) ? $reservations : [];
$statuts = isset($statuts) && is_array($statuts) ? $statuts : [];
$statut = isset($statut) && is_string($statut) ? $statut : '';
$date = isset($date) && is_string($date) ? $date : '';
$client = isset($client) && is_string($client) ? $client : '';
$sort = isset($sort) && is_string($sort) ? $sort : 'recent';
$alerte = isset($alerte) && is_string($alerte) ? $alerte : '';
$alerteLabels = [
    'stock-bas' => 'Stock bas (départs à venir avec 3 places libres ou moins)',
    'en-retard' => 'Réservations en retard (en attente, départ déjà passé)',
];
$totalConfirme = isset($total_confirme) && is_numeric($total_confirme) ? (float) $total_confirme : 0.0;
$caGlobal = isset($ca_global) && is_numeric($ca_global) ? (float) $ca_global : 0.0;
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
    <h1>Suivi des réservations</h1>
    <?php if ($error !== ''): ?><p role="alert"><span aria-hidden="true">⚠</span> <?= $escape($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p role="status"><span aria-hidden="true">✔</span> <?= $escape($success) ?></p><?php endif; ?>
    <?php if (isset($alerteLabels[$alerte])): ?>
        <p><span aria-hidden="true">⚠</span> Filtre alerte actif : <?= $escape($alerteLabels[$alerte]) ?>
            — <a href="<?= $escape($base_url . 'admin/reservations') ?>">Voir toutes les réservations</a></p>
    <?php endif; ?>

    <form id="admin-reservations-search" class="filters" method="get" action="<?= $escape($base_url . 'admin/reservations') ?>">
        <?php if (isset($alerteLabels[$alerte])): ?>
            <input type="hidden" name="alerte" value="<?= $escape($alerte) ?>">
        <?php endif; ?>
        <div>
            <label for="ar-client">Client</label>
            <input id="ar-client" type="search" name="client" value="<?= $escape($client) ?>"
                   placeholder="Nom ou e-mail" maxlength="80" autocomplete="off">
        </div>
        <div>
            <label for="ar-statut">Statut</label>
            <select id="ar-statut" name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach ($statuts as $item): ?>
                    <option value="<?= $escape((string) $item) ?>"<?= $item === $statut ? ' selected' : '' ?>><?= $escape((string) $item) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="ar-date">Date</label>
            <input id="ar-date" type="date" name="date" value="<?= $escape($date) ?>">
        </div>
        <div>
            <label for="ar-tri">Tri</label>
            <select id="ar-tri" name="tri">
                <option value="recent"<?= $sort === 'recent' ? ' selected' : '' ?>>Plus récentes</option>
                <option value="ancien"<?= $sort === 'ancien' ? ' selected' : '' ?>>Plus anciennes</option>
                <option value="montant"<?= $sort === 'montant' ? ' selected' : '' ?>>Montant décroissant</option>
                <option value="statut"<?= $sort === 'statut' ? ' selected' : '' ?>>Statut</option>
            </select>
        </div>
        <button class="btn btn--primary" type="submit"><span class="button-label">Filtrer</span></button>
    </form>

    <?php if ($reservations === []): ?>
        <div class="empty-state"><strong>Aucune réservation ne correspond aux filtres.</strong> Réessayez avec d'autres critères.</div>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <thead><tr><th>N°</th><th>Client</th><th>Trajet</th><th>Places</th><th>Statut</th><th>Montant</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <td><?= (int) $reservation['id_reservation'] ?></td>
                        <td><?= $escape((string) $reservation['nom_utilisateur']) ?><br><small><?= $escape((string) $reservation['email_utilisateur']) ?></small></td>
                        <td><?= $escape(App\Model\Trajet::cityName((string) $reservation['gare_depart'])) ?> → <?= $escape(App\Model\Trajet::cityName((string) $reservation['gare_arrivee'])) ?></td>
                        <td><?= (int) $reservation['nombre_place_reservation'] ?></td>
                        <td><span class="badge <?= $statusClass((string) $reservation['statut_reservation']) ?>"><?= $escape((string) $reservation['statut_reservation']) ?></span></td>
                        <td><?= $escape(number_format((float) $reservation['montant_reservation'], 0, ',', ' ')) ?> Ar</td>
                        <td><a href="<?= $escape($base_url . 'admin/reservations/' . (int) $reservation['id_reservation']) ?>">Détail</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><th colspan="5">Total confirmé affiché / total global</th><th colspan="2"><?= $escape(number_format($totalConfirme, 0, ',', ' ')) ?> / <?= $escape(number_format($caGlobal, 0, ',', ' ')) ?> Ar</th></tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</section>
<script nonce="<?= $escape($csp_nonce) ?>">
    // Recherche client avec délai de déclenchement ; les filtres restent dans l'URL.
    (function () {
        var input = document.getElementById('ar-client');
        var form = document.getElementById('admin-reservations-search');
        if (!input || !form) return;
        var timer;
        input.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () { form.submit(); }, 350);
        });
    })();
</script>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/../../layout.php';
