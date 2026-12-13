<?php

$title = 'Vérification de l’e-mail — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$verified = isset($verified) && $verified === true;
$email = isset($email) && is_string($email) ? $email : '';
$csrf_token = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$error = isset($error) && is_string($error) ? $error : '';
$success = isset($success) && is_string($success) ? $success : '';
$flashError = isset($flash_error) && is_string($flash_error) ? $flash_error : '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

ob_start();
?>
<section class="card">
    <h1>Vérification de l’adresse e-mail</h1>

    <?php if ($verified): ?>
        <p class="message" role="status">Votre adresse e-mail est vérifiée. Vous pouvez réserver et payer.</p>
    <?php else: ?>
        <p>Votre adresse <strong><?= $escape($email) ?></strong> n’est pas encore vérifiée. Vous pouvez consulter le catalogue et votre profil, mais la réservation et le paiement sont bloqués.</p>
        <p>Le lien de vérification a été écrit dans <code>app/log/mail.log</code> (envoi simulé). Il est valable 24 heures et utilisable une seule fois.</p>

        <?php if ($error !== '' || $flashError !== ''): ?>
            <p class="message" role="alert"><?= $escape($error !== '' ? $error : $flashError) ?></p>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <p class="message" role="status"><?= $escape($success) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= $escape($base_url . 'verification-email/renvoyer') ?>">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
            <button type="submit">Renvoyer le lien de vérification</button>
        </form>
    <?php endif; ?>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/layout.php';
