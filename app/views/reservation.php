<?php

$title = 'Choisir un trajet — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$escape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$regions = isset($regions) && is_array($regions) ? $regions : [];
$destination_regions = isset($destination_regions) && is_array($destination_regions)
    ? $destination_regions
    : [];
$departure_region = isset($departure_region) && is_string($departure_region)
    ? $departure_region
    : '';
$destination_region = isset($destination_region) && is_string($destination_region)
    ? $destination_region
    : '';
$station_pairs = isset($station_pairs) && is_array($station_pairs) ? $station_pairs : [];
$error = isset($error) && is_string($error) ? $error : '';
ob_start();
?>
<section class="card" aria-labelledby="reservation-title">
    <h1 id="reservation-title">Choisir un trajet</h1>
    <p>Sélectionnez une région de départ, puis une province de destination.</p>

    <?php if ($error !== ''): ?>
        <p role="alert"><?= $escape($error) ?></p>
    <?php endif; ?>

    <?php if ($regions === []): ?>
        <p role="status">Aucune région de départ avec un trajet disponible n’a été trouvée.</p>
    <?php else: ?>
        <form method="get" action="<?= $escape($base_url) ?>reservation">
            <label for="region">Région de départ</label>
            <select id="region" name="region" required>
                <option value="">Choisir une région</option>
                <?php foreach ($regions as $region): ?>
                    <?php if (is_string($region)): ?>
                        <option value="<?= $escape($region) ?>"<?= $region === $departure_region ? ' selected' : '' ?>>
                            <?= $escape($region) ?>
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <button type="submit">Afficher les destinations</button>
        </form>

        <?php if ($departure_region !== ''): ?>
            <?php if ($destination_regions === []): ?>
                <p role="status">Aucune destination n’est accessible depuis cette région.</p>
            <?php else: ?>
                <form method="get" action="<?= $escape($base_url) ?>reservation">
                    <input type="hidden" name="region" value="<?= $escape($departure_region) ?>">
                    <label for="destination_region">Province de destination</label>
                    <select id="destination_region" name="destination_region" required>
                        <option value="">Choisir une province</option>
                        <?php foreach ($destination_regions as $region): ?>
                            <?php if (is_string($region)): ?>
                                <option value="<?= $escape($region) ?>"<?= $region === $destination_region ? ' selected' : '' ?>>
                                    <?= $escape($region) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Afficher les gares</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($destination_region !== '' && $station_pairs !== []): ?>
        <h2>Gares desservies</h2>
        <p>
            Trajets de la région <?= $escape($departure_region) ?>
            vers <?= $escape($destination_region) ?> :
        </p>
        <ul>
            <?php foreach ($station_pairs as $pair): ?>
                <?php if (
                    is_array($pair)
                    && isset($pair['departure_station'], $pair['destination_station'])
                    && is_string($pair['departure_station'])
                    && is_string($pair['destination_station'])
                ): ?>
                    <li>
                        <?= $escape($pair['departure_station']) ?>
                        → <?= $escape($pair['destination_station']) ?>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/layout.php';
