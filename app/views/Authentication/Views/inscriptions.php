<?php

$title = 'Créer un compte — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$escape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$error = isset($error) && is_string($error) ? $error : '';
$csrf_token = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$old = isset($old) && is_array($old) ? $old : [];
$name = isset($old['nom_utilisateur']) && is_string($old['nom_utilisateur'])
    ? $old['nom_utilisateur']
    : '';
$email = isset($old['email_utilisateur']) && is_string($old['email_utilisateur'])
    ? $old['email_utilisateur']
    : '';
$phone = isset($old['telephone_utilisateur']) && is_string($old['telephone_utilisateur'])
    ? $old['telephone_utilisateur']
    : '';
ob_start();
?>
<section class="card" aria-labelledby="register-title">
    <h1 id="register-title">Créer un compte</h1>
    <?php if ($error !== ''): ?>
        <p role="alert"><?= $escape($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= $escape($base_url) ?>inscription">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf_token) ?>">
        <label for="nom_utilisateur">Nom complet</label>
        <input
            id="nom_utilisateur"
            name="nom_utilisateur"
            type="text"
            autocomplete="name"
            maxlength="100"
            value="<?= $escape($name) ?>"
            required
        >
        <label for="email_utilisateur">Adresse e-mail</label>
        <input
            id="email_utilisateur"
            name="email_utilisateur"
            type="email"
            autocomplete="email"
            maxlength="50"
            value="<?= $escape($email) ?>"
            required
        >
        <label for="telephone_utilisateur">Téléphone</label>
        <input
            id="telephone_utilisateur"
            name="telephone_utilisateur"
            type="tel"
            autocomplete="tel"
            maxlength="20"
            value="<?= $escape($phone) ?>"
            required
        >
        <label for="mdp_utilisateur">Mot de passe</label>
        <input
            id="mdp_utilisateur"
            name="mdp_utilisateur"
            type="password"
            autocomplete="new-password"
            minlength="8"
            maxlength="72"
            required
        >
        <label for="confirmation_mdp">Confirmer le mot de passe</label>
        <input
            id="confirmation_mdp"
            name="confirmation_mdp"
            type="password"
            autocomplete="new-password"
            minlength="8"
            maxlength="72"
            required
        >
        <button type="submit">Créer mon compte</button>
    </form>
    <p>Vous avez déjà un compte ?
        <a href="<?= $escape($base_url) ?>connexion">Se connecter</a>
    </p>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php';