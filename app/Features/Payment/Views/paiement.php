<?php

$title = 'Paiement — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$escape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$checkout = isset($checkout) && is_array($checkout) ? $checkout : null;
$csrf_token = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$error = isset($error) && is_string($error) ? $error : '';
$success = isset($success) && is_string($success) ? $success : '';
ob_start();
?>
<section class="card" aria-labelledby="payment-title">
    <h1 id="payment-title">Paiement de la réservation</h1>
    <?php if ($error !== ''): ?>
        <p role="alert"><?= $escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p role="status"><?= $escape($success) ?></p>
    <?php endif; ?>

    <?php if ($checkout === null): ?>
        <p>Le récapitulatif de cette réservation n’est pas disponible.</p>
    <?php else: ?>
        <h2>Récapitulatif</h2>
        <dl>
            <dt>Réservation</dt>
            <dd>n° <?= (int) $checkout['id'] ?></dd>
            <dt>Trajet</dt>
            <dd>
                <?= $escape((string) $checkout['departure_station']) ?>
                → <?= $escape((string) $checkout['destination_station']) ?>
            </dd>
            <dt>Départ</dt>
            <dd><?= $escape((string) $checkout['departure_time']) ?></dd>
            <dt>Places</dt>
            <dd><?= (int) $checkout['seat_count'] ?></dd>
            <dt>Montant total</dt>
            <dd><?= $escape(number_format((float) $checkout['total'], 2, ',', ' ')) ?> Ar</dd>
            <dt>Statut de la réservation</dt>
            <dd><?= $escape((string) $checkout['status']) ?></dd>
            <?php if ($checkout['status'] === 'en attente'): ?>
                <dt>Expiration du blocage</dt>
                <dd><?= $escape((string) $checkout['expires_at']) ?></dd>
            <?php endif; ?>
        </dl>

        <h2>Historique des paiements</h2>
        <?php if ($checkout['payments'] === []): ?>
            <p>Aucune tentative de paiement n’a été enregistrée.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($checkout['payments'] as $payment): ?>
                    <li>
                        <?= $escape((string) $payment['mode']) ?> —
                        référence <?= $escape((string) $payment['reference']) ?> —
                        <?= $escape((string) $payment['status']) ?> —
                        <?= $escape((string) $payment['created_at']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($checkout['can_submit']): ?>
            <h2>Soumettre une référence Orange Money</h2>
            <p>
                Effectuez le paiement Orange Money hors de l’application, puis saisissez sa référence.
                La réservation ne sera pas confirmée avant vérification manuelle par un administrateur.
            </p>
            <form method="post" action="<?= $escape($base_url) ?>paiement">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                <input type="hidden" name="reservation_id" value="<?= (int) $checkout['id'] ?>">
                <label for="reference_paiement">Référence de transaction Orange Money</label>
                <input
                    id="reference_paiement"
                    name="reference_paiement"
                    type="text"
                    required
                    minlength="4"
                    maxlength="100"
                    autocomplete="off"
                >
                <button type="submit">Soumettre pour vérification</button>
            </form>
        <?php elseif ($checkout['status'] === 'confirmée'): ?>
            <p role="status">La réservation est confirmée. Le remboursement éventuel ne modifie pas son statut.</p>
        <?php elseif ($checkout['status'] === 'en attente' && $checkout['payments'] !== []): ?>
            <p role="status">Un paiement est déjà en attente de vérification ou la réservation a expiré.</p>
        <?php elseif ($checkout['status'] === 'en attente'): ?>
            <p role="alert">La réservation a expiré ou ses détails sont incohérents. Aucun paiement ne peut être soumis.</p>
        <?php endif; ?>
    <?php endif; ?>

    <p><a href="<?= $escape($base_url) ?>reservation">Retour à la réservation</a></p>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php';
