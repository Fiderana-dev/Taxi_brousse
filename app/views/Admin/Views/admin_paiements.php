<?php

$title = 'Vérification des paiements — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$escape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$payments = isset($payments) && is_array($payments) ? $payments : [];
$admin_name = isset($admin_name) && is_string($admin_name) ? $admin_name : '';
$csrf_token = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$error = isset($error) && is_string($error) ? $error : '';
$success = isset($success) && is_string($success) ? $success : '';
ob_start();
?>
<section class="card" aria-labelledby="admin-payments-title">
    <h1 id="admin-payments-title">Vérification des paiements</h1>
    <p>Connecté en tant que <?= $escape($admin_name) ?>.</p>
    <?php if ($error !== ''): ?>
        <p role="alert"><?= $escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p role="status"><?= $escape($success) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= $escape($base_url) ?>admin/deconnexion">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <button type="submit">Se déconnecter</button>
    </form>

    <?php if ($payments === []): ?>
        <p>Aucun paiement n’a été soumis.</p>
    <?php else: ?>
        <?php foreach ($payments as $payment): ?>
            <article class="card" aria-labelledby="payment-<?= (int) $payment['id_paiement'] ?>">
                <h2 id="payment-<?= (int) $payment['id_paiement'] ?>">
                    Paiement n° <?= (int) $payment['id_paiement'] ?>
                    — <?= $escape((string) $payment['statut_paiement']) ?>
                </h2>
                <dl>
                    <dt>Client</dt>
                    <dd>
                        <?= $escape((string) $payment['nom_utilisateur']) ?>
                        (<?= $escape((string) $payment['email_utilisateur']) ?>)
                    </dd>
                    <dt>Réservation / trajet</dt>
                    <dd>
                        n° <?= (int) $payment['id_reservation'] ?> —
                        <?= $escape((string) $payment['departure_station']) ?>
                        → <?= $escape((string) $payment['destination_station']) ?>
                    </dd>
                    <dt>Date de départ</dt>
                    <dd><?= $escape((string) $payment['date_depart']) ?></dd>
                    <dt>Places et montant</dt>
                    <dd>
                        <?= (int) $payment['nombre_place_reservation'] ?> place(s) —
                        <?= $escape(number_format((float) $payment['montant_paiement'], 2, ',', ' ')) ?> Ar
                    </dd>
                    <dt>Mode et référence</dt>
                    <dd>
                        <?= $escape((string) $payment['mode_paiement']) ?> —
                        <?= $escape((string) $payment['reference_paiement']) ?>
                    </dd>
                    <dt>Soumis le</dt>
                    <dd><?= $escape((string) $payment['date_paiement']) ?></dd>
                </dl>

                <?php if ($payment['statut_paiement'] === 'en attente'): ?>
                    <?php if ((int) $payment['can_validate'] === 1): ?>
                        <p>Vérifiez la transaction dans le portail Orange Money avant toute validation.</p>
                        <form method="post" action="<?= $escape($base_url) ?>admin/paiements/valider">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                            <input type="hidden" name="payment_id" value="<?= (int) $payment['id_paiement'] ?>">
                            <button type="submit">Valider après vérification</button>
                        </form>
                    <?php else: ?>
                        <p role="alert">La réservation a expiré ou les montants/détails ne concordent pas.</p>
                    <?php endif; ?>
                    <form method="post" action="<?= $escape($base_url) ?>admin/paiements/refuser">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                        <input type="hidden" name="payment_id" value="<?= (int) $payment['id_paiement'] ?>">
                        <button type="submit">Refuser le paiement</button>
                    </form>
                <?php elseif ($payment['statut_paiement'] === 'valide'): ?>
                    <p>La réservation est confirmée.</p>
                    <p>Après avoir effectué le remboursement réel, marquez-le ici. La réservation restera confirmée.</p>
                    <form method="post" action="<?= $escape($base_url) ?>admin/paiements/rembourser">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
                        <input type="hidden" name="payment_id" value="<?= (int) $payment['id_paiement'] ?>">
                        <button type="submit">Marquer comme remboursé</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php';
