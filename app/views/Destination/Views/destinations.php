<?php

$title = 'Destinations — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$body_class = 'dest-page';
$extra_head = '<link rel="stylesheet" href="' . htmlspecialchars($base_url . 'assets/destinations/destinations.css', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$departures = isset($departures) && is_array($departures) ? $departures : [];
$departure = isset($departure) && is_string($departure) ? $departure : '';
$departure_region = isset($departure_region) && is_string($departure_region) ? $departure_region : '';
$search = isset($search) && is_string($search) ? $search : '';
$sort = isset($sort) && is_string($sort) ? $sort : 'proches';
$destinations = isset($destinations) && is_array($destinations) ? $destinations : [];

/** @param array<string,string> $params */
$pageUrl = static function (array $params) use ($base_url, $escape): string {
    return $escape($base_url . 'destinations?' . http_build_query($params));
};

$destinationPhotos = [
    'Ambositra' => 'Ambositra.jpg',
    'Antsirabe' => 'Antsirabe.jpg',
    'Fianarantsoa' => 'Fianarantsoa.jpg',
    'Mahajanga' => 'Mahajanga.jpg',
    'Mananjary' => 'Mananjary.jpg',
    'Manakara' => 'Manakara.jpg',
    'Miarinarivo' => 'Miarinarivo.jpg',
    'Morondava' => 'Morondava.jpg',
    'Sambava' => 'Sambava.jpg',
    'Toamasina' => 'Toamasina.jpg',
    'Toliara' => 'Toliara.jpg',
    'Tsiroanomandidy' => 'Tsiroanomandidy.jpg',
    'Ihosy' => 'Ihosy.jpg',
];
$sortOptions = [
    'proches' => 'Plus proches',
    'moins-cheres' => 'Moins chères',
    'az' => 'De A à Z',
];
$count = count($destinations);

ob_start();
?>
<section class="dest-wrap">
    <div class="dest-hero">
        <h1>Destinations</h1>
        <p>Toutes les villes desservies par Taxi-Brousse, au départ de la ville de votre choix.</p>
    </div>

    <?php if ($departures === []): ?>
        <p class="dest-empty">Aucun trajet enregistré pour le moment.</p>
    <?php else: ?>
        <p class="dest-label">Au départ de</p>
        <div class="dest-pills">
            <?php foreach ($departures as $city): ?>
                <?php $params = ['depart' => $city, 'tri' => $sort]; ?>
                <?php if ($search !== ''): ?>
                    <?php $params['q'] = $search; ?>
                <?php endif; ?>
                <a class="dest-pill<?= $city === $departure ? ' is-active' : '' ?>"
                   href="<?= $pageUrl($params) ?>"
                   <?= $city === $departure ? 'aria-current="true"' : '' ?>><?= $escape($city) ?></a>
            <?php endforeach; ?>
        </div>

        <div class="dest-tools">
            <form class="dest-search" method="get" action="<?= $escape($base_url . 'destinations') ?>">
                <input type="hidden" name="depart" value="<?= $escape($departure) ?>">
                <input type="hidden" name="tri" value="<?= $escape($sort) ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="M20 20l-4-4"></path>
                </svg>
                <input type="search" name="q" value="<?= $escape($search) ?>" placeholder="Rechercher une destination" aria-label="Rechercher une destination">
            </form>

            <div class="dest-sorts" aria-label="Trier les destinations">
                <?php foreach ($sortOptions as $key => $label): ?>
                    <?php $params = ['depart' => $departure, 'tri' => $key]; ?>
                    <?php if ($search !== ''): ?>
                        <?php $params['q'] = $search; ?>
                    <?php endif; ?>
                    <a class="dest-sort<?= $key === $sort ? ' is-active' : '' ?>"
                       href="<?= $pageUrl($params) ?>"
                       <?= $key === $sort ? 'aria-current="true"' : '' ?>><?= $escape($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <p class="dest-count"><?= $count ?> destination<?= $count > 1 ? 's' : '' ?> depuis <?= $escape($departure) ?></p>

        <?php if ($count === 0): ?>
            <p class="dest-empty">Aucune destination ne correspond à votre recherche.</p>
        <?php else: ?>
            <div class="dest-grid">
                <?php foreach ($destinations as $destination): ?>
                    <?php
                    $city = (string) $destination['city'];
                    $distance = (int) $destination['distance'];
                    $fare = $destination['fare'];
                    $fareText = $fare === null
                        ? 'Tarif sur demande'
                        : 'dès ' . number_format((float) $fare, 0, ',', ' ') . ' Ar';
                    $meta = $fareText . ', environ ' . number_format($distance, 0, ',', ' ') . ' km';
                    $photo = $destinationPhotos[$city] ?? null;
                    $reservationUrl = $base_url . 'reservation?' . http_build_query([
                        'region' => $departure_region,
                        'destination_region' => (string) $destination['region'],
                    ]);
                    ?>
                    <a class="dest-card" href="<?= $escape($reservationUrl) ?>">
                        <?php if ($photo !== null): ?>
                            <div class="dest-card__photo">
                                <img src="<?= $escape($base_url . 'assets/destinations/photos/' . $photo) ?>"
                                     alt="<?= $escape($city) ?>" loading="lazy">
                            </div>
                        <?php endif; ?>
                        <div class="dest-card__body">
                            <h2 class="dest-card__title"><?= $escape($city) ?></h2>
                            <p class="dest-card__meta"><?= $escape($meta) ?></p>
                            <span class="dest-card__badge">Premium</span>
                            <svg class="dest-card__arrow" width="18" height="18" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M9 5l7 7-7 7"></path>
                            </svg>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php';
