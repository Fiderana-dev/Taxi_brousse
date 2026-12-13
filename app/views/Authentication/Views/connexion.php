<?php

$title = 'Se connecter — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$escape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$error = isset($error) && is_string($error) ? $error : '';
$success = isset($success) && is_string($success) ? $success : '';
$csrf_token = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
ob_start();
?>
<section class="card" aria-labelledby="login-title">
    <h1 id="login-title">Se connecter</h1>
    <?php if ($error !== ''): ?>
        <p role="alert"><?= $escape($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <p role="status"><?= $escape($success) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= $escape($base_url) ?>connexion">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" required maxlength="50">
        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button type="submit">Se connecter</button>
    </form>
    <p>Vous n’avez pas encore de compte ?
        <a href="<?= $escape($base_url) ?>inscription">Créer un compte</a>
    </p>
    <p><a href="<?= $escape($base_url) ?>mot-de-passe-oublie">Mot de passe oublié ?</a></p>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php';
