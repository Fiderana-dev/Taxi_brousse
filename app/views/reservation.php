<?php

$title = 'Choisir un trajet — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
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
$route_id = isset($route_id) && is_int($route_id) ? $route_id : 0;
$selected_route = isset($selected_route) && is_array($selected_route) ? $selected_route : null;
$available_dates = isset($available_dates) && is_array($available_dates) ? $available_dates : [];
$departure_date = isset($departure_date) && is_string($departure_date) ? $departure_date : '';
$departure_id = isset($departure_id) && is_int($departure_id) ? $departure_id : 0;
$departures = isset($departures) && is_array($departures) ? $departures : [];
$selected_departure = isset($selected_departure) && is_array($selected_departure)
    ? $selected_departure
    : null;
$seat_selection = isset($seat_selection) && is_array($seat_selection) ? $seat_selection : null;
$csrf_token = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$seat_error = isset($seat_error) && is_string($seat_error) ? $seat_error : '';
$reservation_confirmation = isset($reservation_confirmation) && is_array($reservation_confirmation)
    ? $reservation_confirmation
    : null;
$csp_nonce = isset($csp_nonce) && is_string($csp_nonce) ? $csp_nonce : '';
$error = isset($error) && is_string($error) ? $error : '';
ob_start();
?>
<section class="card" aria-labelledby="reservation-title">
    <h1 id="reservation-title">Choisir un trajet</h1>
    <p>Sélectionnez une région de départ, puis une province de destination.</p>

    <?php if ($error !== ''): ?>
        <p role="alert"><?= $escape($error) ?></p>
    <?php endif; ?>
    <?php if ($seat_error !== ''): ?>
        <p role="alert"><?= $escape($seat_error) ?></p>
    <?php endif; ?>
    <?php if ($reservation_confirmation !== null): ?>
        <section class="reservation-confirmation" role="status" aria-labelledby="reservation-confirmation-title">
            <h2 id="reservation-confirmation-title">Places enregistrées</h2>
            <p>
                Réservation n° <?= (int) $reservation_confirmation['id'] ?> —
                <?= (int) $reservation_confirmation['seat_count'] ?> place(s) :
                <?php foreach ($reservation_confirmation['seats'] as $index => $seatNumber): ?>
                    <?= $index > 0 ? ', ' : '' ?><?= (int) $seatNumber ?>
                <?php endforeach; ?>
            </p>
            <p>Montant total : <?= $escape(number_format((float) $reservation_confirmation['total'], 2, ',', ' ')) ?></p>
            <p>Ces places sont bloquées jusqu’au <?= $escape((string) $reservation_confirmation['expires_at']) ?>.</p>
            <p>Le paiement n’est pas encore activé.</p>
        </section>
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
                    && isset($pair['id'])
                    && is_int($pair['id'])
                    && isset($pair['departure_station'], $pair['destination_station'])
                    && is_string($pair['departure_station'])
                    && is_string($pair['destination_station'])
                ): ?>
                    <li>
                        <?= $escape($pair['departure_station']) ?>
                        → <?= $escape($pair['destination_station']) ?>
                        <?php if ($route_id === $pair['id']): ?>
                            <strong>(trajet sélectionné)</strong>
                        <?php else: ?>
                            <form method="get" action="<?= $escape($base_url) ?>reservation">
                                <input type="hidden" name="region" value="<?= $escape($departure_region) ?>">
                                <input type="hidden" name="destination_region" value="<?= $escape($destination_region) ?>">
                                <input type="hidden" name="trajet_id" value="<?= $pair['id'] ?>">
                                <button type="submit">Choisir ce trajet</button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($selected_route !== null): ?>
        <h2>Date et heure de départ</h2>
        <p>
            <?= $escape((string) $selected_route['departure_station']) ?>
            → <?= $escape((string) $selected_route['destination_station']) ?>
        </p>

        <?php if ($available_dates === []): ?>
            <p role="status">Aucun départ futur disponible pour ce trajet.</p>
        <?php else: ?>
            <form method="get" action="<?= $escape($base_url) ?>reservation">
                <input type="hidden" name="region" value="<?= $escape($departure_region) ?>">
                <input type="hidden" name="destination_region" value="<?= $escape($destination_region) ?>">
                <input type="hidden" name="trajet_id" value="<?= $route_id ?>">
                <label for="date_depart">Date de départ</label>
                <select id="date_depart" name="date_depart" required>
                    <option value="">Choisir une date</option>
                    <?php foreach ($available_dates as $date): ?>
                        <?php if (is_string($date)): ?>
                            <option value="<?= $escape($date) ?>"<?= $date === $departure_date ? ' selected' : '' ?>>
                                <?= $escape($date) ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Afficher les départs</button>
            </form>
        <?php endif; ?>

        <?php if ($departure_date !== ''): ?>
            <h3>Départs disponibles le <?= $escape($departure_date) ?></h3>
            <?php if ($departures === []): ?>
                <p role="status">Aucun départ disponible à cette date.</p>
            <?php elseif ($selected_departure !== null): ?>
                <p role="status">
                    Départ sélectionné à <?= $escape((string) $selected_departure['time']) ?>,
                    véhicule <?= $escape((string) $selected_departure['vehicle_number']) ?>
                    (<?= $escape((string) $selected_departure['vehicle_type']) ?>).
                </p>
            <?php else: ?>
                <form method="get" action="<?= $escape($base_url) ?>reservation">
                    <input type="hidden" name="region" value="<?= $escape($departure_region) ?>">
                    <input type="hidden" name="destination_region" value="<?= $escape($destination_region) ?>">
                    <input type="hidden" name="trajet_id" value="<?= $route_id ?>">
                    <input type="hidden" name="date_depart" value="<?= $escape($departure_date) ?>">
                    <fieldset>
                        <legend>Choisir un horaire et un véhicule</legend>
                        <?php foreach ($departures as $departure): ?>
                            <?php if (
                                is_array($departure)
                                && isset(
                                    $departure['id'],
                                    $departure['time'],
                                    $departure['status'],
                                    $departure['vehicle_number'],
                                    $departure['vehicle_type']
                                )
                                && is_int($departure['id'])
                            ): ?>
                                <label>
                                    <input
                                        type="radio"
                                        name="depart_id"
                                        value="<?= $departure['id'] ?>"
                                        required
                                    >
                                    <?= $escape((string) $departure['time']) ?>
                                    — véhicule <?= $escape((string) $departure['vehicle_number']) ?>
                                    (<?= $escape((string) $departure['vehicle_type']) ?>),
                                    statut : <?= $escape((string) $departure['status']) ?>
                                </label>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </fieldset>
                    <button type="submit">Choisir ce départ</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($seat_selection !== null): ?>
            <section aria-labelledby="seat-selection-title">
                <h3 id="seat-selection-title">Choisir les places</h3>
                <p>
                    Véhicule <?= $escape((string) $seat_selection['vehicle_number']) ?>
                    (<?= $escape((string) $seat_selection['vehicle_type']) ?>),
                    départ à <?= $escape((string) $seat_selection['departure_time']) ?>.
                </p>
                <?php if ($seat_selection['unit_price'] === null): ?>
                    <p role="alert">Le tarif de ce trajet n’est pas configuré. L’enregistrement est indisponible.</p>
                <?php else: ?>
                    <p>Prix par place : <?= $escape(number_format((float) $seat_selection['unit_price'], 2, ',', ' ')) ?></p>
                <?php endif; ?>

                <form method="post" action="<?= $escape($base_url) ?>reservation/places">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                    <input type="hidden" name="region" value="<?= $escape($departure_region) ?>">
                    <input type="hidden" name="destination_region" value="<?= $escape($destination_region) ?>">
                    <input type="hidden" name="trajet_id" value="<?= $route_id ?>">
                    <input type="hidden" name="date_depart" value="<?= $escape($departure_date) ?>">
                    <input type="hidden" name="depart_id" value="<?= $departure_id ?>">
                    <div class="seat-grid" aria-label="Places du véhicule">
                        <?php foreach ($seat_selection['seats'] as $seat): ?>
                            <?php if (is_array($seat) && isset($seat['id'], $seat['number'], $seat['available'])): ?>
                                <label class="seat-tile<?= $seat['available'] ? ' seat-available' : ' seat-unavailable' ?>">
                                    <input
                                        type="checkbox"
                                        name="places[]"
                                        value="<?= (int) $seat['id'] ?>"
                                        data-seat-checkbox
                                        <?= $seat['available'] ? '' : 'disabled' ?>
                                    >
                                    <span>Place <?= (int) $seat['number'] ?></span>
                                    <span><?= $seat['available'] ? 'Disponible' : 'Réservée' ?></span>
                                </label>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <p>Places sélectionnées : <output id="selected-seat-count">0</output></p>
                    <p>
                        Montant total :
                        <output id="selected-seat-total">
                            <?= $seat_selection['unit_price'] === null
                                ? 'Tarif non configuré'
                                : number_format(0, 2, ',', ' ') ?>
                        </output>
                    </p>
                    <button
                        type="submit"
                        id="save-seat-selection"
                        <?= $seat_selection['unit_price'] === null ? 'disabled' : '' ?>
                    >
                        Enregistrer les places
                    </button>
                </form>
                <?php if ($seat_selection['unit_price'] !== null): ?>
                    <script nonce="<?= $escape($csp_nonce) ?>">
                        (() => {
                            const checkboxes = Array.from(document.querySelectorAll('[data-seat-checkbox]:not(:disabled)'));
                            const count = document.getElementById('selected-seat-count');
                            const total = document.getElementById('selected-seat-total');
                            const button = document.getElementById('save-seat-selection');
                            const unitPrice = <?= json_encode((float) $seat_selection['unit_price'], JSON_THROW_ON_ERROR) ?>;
                            const formatter = new Intl.NumberFormat('fr-FR', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                            const updateTotal = () => {
                                const selectedCount = checkboxes.filter((checkbox) => checkbox.checked).length;
                                count.textContent = String(selectedCount);
                                total.textContent = formatter.format(unitPrice * selectedCount);
                                button.disabled = selectedCount === 0;
                            };
                            checkboxes.forEach((checkbox) => checkbox.addEventListener('change', updateTotal));
                            updateTotal();
                        })();
                    </script>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/layout.php';
