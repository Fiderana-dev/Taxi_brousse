<?php

$title = 'Connexion administrateur — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$escape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$csrf_token = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$error = isset($error) && is_string($error) ? $error : '';
ob_start();
?>
<section class="card" aria-labelledby="admin-login-title">
    <h1 id="admin-login-title">Connexion administrateur</h1>
    <?php if ($error !== ''): ?>
        <p role="alert"><?= $escape($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= $escape($base_url) ?>admin/connexion">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" required maxlength="50">
        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button type="submit">Se connecter</button>
    </form>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php';
