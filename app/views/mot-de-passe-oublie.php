<?php

$title = 'Mot de passe oublié — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$csrf_token = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$email = isset($email) && is_string($email) ? $email : '';
$error = isset($error) && is_string($error) ? $error : '';
$success = isset($success) && is_string($success) ? $success : '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

ob_start();
?>
<section class="card">
    <h1>Mot de passe oublié</h1>
    <p>Saisissez votre adresse e-mail : si un compte correspond, un lien de réinitialisation valable 30 minutes vous sera envoyé (simulé dans <code>app/log/mail.log</code>).</p>

    <?php if ($error !== ''): ?>
        <p class="message" role="alert"><?= $escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p class="message" role="status"><?= $escape($success) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= $escape($base_url . 'mot-de-passe-oublie') ?>">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" required maxlength="50" value="<?= $escape($email) ?>">
        <button type="submit">Envoyer le lien</button>
    </form>
    <p><a href="<?= $escape($base_url . 'connexion') ?>">Retour à la connexion</a></p>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/layout.php';
