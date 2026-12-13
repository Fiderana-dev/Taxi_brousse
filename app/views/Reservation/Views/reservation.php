<?php

$title = 'Choisir un trajet — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$escape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$stations = isset($stations) && is_array($stations) ? $stations : [];
$departure_station_id = isset($departure_station_id) && is_int($departure_station_id)
    ? $departure_station_id
    : 0;
$destination_stations = isset($destination_stations) && is_array($destination_stations)
    ? $destination_stations
    : [];
$destination_station_id = isset($destination_station_id) && is_int($destination_station_id)
    ? $destination_station_id
    : 0;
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
    <p>Choisissez une gare de départ, puis une gare accessible depuis celle-ci.</p>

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
            <?php if ($reservation_confirmation['status'] === 'en attente'): ?>
                <p>Les places sont bloquées jusqu’au <?= $escape((string) $reservation_confirmation['expires_at']) ?>.</p>
                <p>La réservation sera confirmée après vérification du paiement.</p>
                <p>
                    <a href="<?= $escape($base_url) ?>paiement?reservation_id=<?= (int) $reservation_confirmation['id'] ?>">
                        Continuer vers le paiement
                    </a>
                </p>
            <?php else: ?>
                <p>Statut : <?= $escape((string) $reservation_confirmation['status']) ?>.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($stations === []): ?>
        <p role="status">Aucune gare routière n’a été trouvée.</p>
    <?php else: ?>
        <form method="get" action="<?= $escape($base_url) ?>reservation">
            <label for="gare_depart_id">Gare routière de départ</label>
            <select id="gare_depart_id" name="gare_depart_id" required>
                <option value="">Choisir une gare de départ</option>
                <?php foreach ($stations as $station): ?>
                    <?php if (is_array($station) && isset($station['id'], $station['name'])): ?>
                        <option value="<?= (int) $station['id'] ?>"<?= (int) $station['id'] === $departure_station_id ? ' selected' : '' ?>>
                            <?= $escape((string) $station['name']) ?>
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <button type="submit">Afficher les gares accessibles</button>
        </form>

        <?php if ($departure_station_id > 0): ?>
            <?php if ($destination_stations === []): ?>
                <p role="status">Aucune gare n’est accessible depuis la gare sélectionnée.</p>
            <?php else: ?>
                <form method="get" action="<?= $escape($base_url) ?>reservation">
                    <input type="hidden" name="gare_depart_id" value="<?= $departure_station_id ?>">
                    <label for="gare_destination_id">Gare routière de destination</label>
                    <select id="gare_destination_id" name="gare_destination_id" required>
                        <option value="">Choisir une gare de destination</option>
                        <?php foreach ($destination_stations as $station): ?>
                            <?php if (is_array($station) && isset($station['id'], $station['name'])): ?>
                                <option value="<?= (int) $station['id'] ?>"<?= (int) $station['id'] === $destination_station_id ? ' selected' : '' ?>>
                                    <?= $escape((string) $station['name']) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Choisir ce trajet</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($selected_route !== null): ?>
        <h2>Trajet sélectionné</h2>
        <p>
            <?= $escape((string) $selected_route['departure_station']) ?>
            → <?= $escape((string) $selected_route['destination_station']) ?>
        </p>
        <h2>Date et heure de départ</h2>

        <?php if ($available_dates === []): ?>
            <p role="status">Aucun départ futur disponible pour ce trajet.</p>
        <?php else: ?>
            <form method="get" action="<?= $escape($base_url) ?>reservation">
                <input type="hidden" name="gare_depart_id" value="<?= $departure_station_id ?>">
                <input type="hidden" name="gare_destination_id" value="<?= $destination_station_id ?>">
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
                    <input type="hidden" name="gare_depart_id" value="<?= $departure_station_id ?>">
                    <input type="hidden" name="gare_destination_id" value="<?= $destination_station_id ?>">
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
                    <input type="hidden" name="gare_depart_id" value="<?= $departure_station_id ?>">
                    <input type="hidden" name="gare_destination_id" value="<?= $destination_station_id ?>">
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
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php';
