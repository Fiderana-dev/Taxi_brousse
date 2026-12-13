<?php

$title = 'Nouveau mot de passe — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$token = isset($token) && is_string($token) ? $token : '';
$csrf_token = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$error = isset($error) && is_string($error) ? $error : '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

ob_start();
?>
<section class="card">
    <h1>Choisir un nouveau mot de passe</h1>
    <?php if ($error !== ''): ?>
        <p class="message" role="alert"><?= $escape($error) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= $escape($base_url . 'mot-de-passe-reinitialiser/' . $token) ?>">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <label for="password">Nouveau mot de passe (8 à 72 caractères)</label>
        <input id="password" name="password" type="password" required minlength="8" maxlength="72">
        <label for="confirmation">Confirmer le mot de passe</label>
        <input id="confirmation" name="confirmation" type="password" required minlength="8" maxlength="72">
        <button type="submit">Enregistrer le nouveau mot de passe</button>
    </form>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/layout.php';
