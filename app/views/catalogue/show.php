<?php

$title = 'Détail du trajet — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$is_authenticated = isset($is_authenticated) && $is_authenticated === true;
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$trajet = isset($trajet) && is_array($trajet) ? $trajet : [];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$depart = App\Model\Trajet::cityName((string) ($trajet['gare_depart'] ?? ''));
$arrivee = App\Model\Trajet::cityName((string) ($trajet['gare_arrivee'] ?? ''));
$fare = $trajet['tarif_actuel'] ?? null;
$fareText = is_numeric($fare) ? number_format((float) $fare, 0, ',', ' ') . ' Ar' : 'Tarif sur demande';
$departs = isset($trajet['departs']) && is_array($trajet['departs']) ? $trajet['departs'] : [];
$reservationUrl = $base_url . 'reservation?' . http_build_query([
    'region' => App\Model\Trajet::regionName((string) ($trajet['gare_depart'] ?? '')),
    'destination_region' => App\Model\Trajet::regionName((string) ($trajet['gare_arrivee'] ?? '')),
]);

ob_start();
?>
<section class="card">
    <h1><?= $escape($depart) ?> → <?= $escape($arrivee) ?></h1>
    <p class="meta">
        <?= (int) ($trajet['distance'] ?? 0) ?> km ·
        Catégorie : <span class="badge badge--wait"><?= $escape((string) ($trajet['categorie'] ?? 'À définir')) ?></span>
    </p>
    <p><strong><?= $escape($fareText) ?></strong> la place ·
        <?= (int) ($trajet['places'] ?? 0) ?> places par véhicule</p>
    <p><a class="btn btn--primary" href="<?= $escape($reservationUrl) ?>">Réserver une place</a></p>
</section>

<section class="card">
    <h2>Départs à venir</h2>
    <?php if ($departs === []): ?>
        <div class="empty-state"><strong>Aucun départ programmé.</strong> Revenez plus tard ou choisissez un autre trajet.</div>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Date et heure</th><th>Véhicule</th><th>Catégorie</th><th>Places libres</th></tr></thead>
                <tbody>
                <?php foreach ($departs as $departure): ?>
                    <tr>
                        <td><?= $escape((string) $departure['date_depart']) ?></td>
                        <td><?= $escape((string) $departure['num_voiture']) ?></td>
                        <td><?= $escape((string) $departure['categorie']) ?></td>
                        <td><?= (int) $departure['places_libres'] ?> / <?= (int) $departure['places_total'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/../layout.php';
