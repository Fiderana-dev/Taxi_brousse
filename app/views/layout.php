<?php

$title = isset($title) && is_string($title) ? $title : 'TransNosy — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$csp_nonce = isset($csp_nonce) && is_string($csp_nonce) ? $csp_nonce : '';
$is_authenticated = isset($is_authenticated) && $is_authenticated === true;
$user_role = isset($user_role) && is_string($user_role) ? $user_role : '';
$email_verified = isset($email_verified) && $email_verified === true;
$logout_csrf_token = isset($logout_csrf_token) && is_string($logout_csrf_token) ? $logout_csrf_token : '';
$body_class = isset($body_class) && is_string($body_class) ? $body_class : '';
$preferred_language = isset($preferred_language) && $preferred_language === 'en' ? 'en' : 'fr';
$extra_head = isset($extra_head) && is_string($extra_head) ? $extra_head : '';
$content = isset($content) && is_string($content) ? $content : '';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$flash_success = isset($flash_success) && is_string($flash_success) ? $flash_success : '';
$flash_error = isset($flash_error) && is_string($flash_error) ? $flash_error : '';
$escape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$is_manager = in_array($user_role, ['admin', 'gestionnaire'], true);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="TransNosy — réservation de places de taxi-brousse entre les gares routières de Madagascar.">
    <title><?= $escape($title) ?></title>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>assets/theme.css">
    <?= $extra_head ?>
</head>
<body<?= $body_class !== '' ? ' class="' . $escape($body_class) . '"' : '' ?>>
    <header>
        <a class="brand" href="<?= $escape($base_url) ?>" aria-label="TransNosy, accueil">
            <img class="brand__logo" src="<?= $escape($base_url . 'assets/images/logo-transnosy.png') ?>" alt="" width="73" height="30">
            <span>TransNosy</span>
        </a>
        <button class="nav-toggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="site-nav">
            <span aria-hidden="true"></span>
            <span aria-hidden="true"></span>
            <span aria-hidden="true"></span>
        </button>
        <nav id="site-nav" aria-label="Navigation principale">
            <a href="<?= $escape($base_url) ?>">Accueil</a>
            <a href="<?= $escape($base_url) ?>trajets">Nos trajets</a>
            <a href="<?= $escape($base_url) ?>destinations">Destinations</a>
            <a href="<?= $escape($base_url) ?>reservation">Réserver</a>
            <?php if ($is_authenticated && $is_manager): ?>
                <span class="nav-separator" aria-hidden="true"></span>
                <a href="<?= $escape($base_url) ?>admin/dashboard">Tableau de bord</a>
                <a href="<?= $escape($base_url) ?>admin/trajets">Trajets</a>
                <a href="<?= $escape($base_url) ?>admin/types">Types</a>
                <a href="<?= $escape($base_url) ?>admin/reservations">Réservations</a>
                <a href="<?= $escape($base_url) ?>admin/corbeille">Corbeille</a>
                <a href="<?= $escape($base_url) ?>admin/journal">Journal</a>
            <?php endif; ?>
            <?php if ($is_authenticated): ?>
                <a href="<?= $escape($base_url) ?>mes-reservations">Mes réservations</a>
                <?php if (!$is_manager && !$email_verified): ?>
                    <a href="<?= $escape($base_url) ?>verification-email">Vérifier mon e-mail</a>
                <?php endif; ?>
                <a href="<?= $escape($base_url) ?>profil" class="profile-icon" aria-label="Mon profil" title="Mon profil">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"></circle>
                        <path d="M4 21a8 8 0 0 1 16 0"></path>
                    </svg>
                </a>
            <?php endif; ?>
        </nav>
        <div class="header__cta">
            <?php if ($is_authenticated): ?>
                <form class="logout-form" method="post" action="<?= $escape($base_url . 'deconnexion') ?>">
                    <input type="hidden" name="csrf_token" value="<?= $escape($logout_csrf_token) ?>">
                    <button type="submit">Se déconnecter</button>
                </form>
            <?php else: ?>
                <a class="header__cta-link" href="<?= $escape($base_url) ?>connexion">Se connecter</a>
            <?php endif; ?>
        </div>
    </header>
    <main>
        <?php if ($breadcrumbs !== []): ?>
            <nav class="breadcrumbs" aria-label="Fil d'Ariane">
                <ol>
                    <?php $last = count($breadcrumbs) - 1; ?>
                    <?php foreach ($breadcrumbs as $index => $crumb): ?>
                        <?php
                        $label = is_array($crumb) && isset($crumb['label']) && is_string($crumb['label']) ? $crumb['label'] : '';
                        $url = is_array($crumb) && isset($crumb['url']) && is_string($crumb['url']) ? $crumb['url'] : '';
                        ?>
                        <li>
                            <?php if ($index < $last && $url !== ''): ?>
                                <a href="<?= $escape($base_url . ltrim($url, '/')) ?>"><?= $escape($label) ?></a>
                            <?php else: ?>
                                <span aria-current="page"><?= $escape($label) ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </nav>
        <?php endif; ?>

        <?php if ($flash_success !== ''): ?>
            <p class="message" role="status"><span aria-hidden="true">✔</span> <strong>Succès :</strong> <?= $escape($flash_success) ?></p>
        <?php endif; ?>
        <?php if ($flash_error !== ''): ?>
            <p class="message" role="alert"><span aria-hidden="true">⚠</span> <strong>Erreur :</strong> <?= $escape($flash_error) ?></p>
        <?php endif; ?>

        <?= $content ?>
    </main>
    <footer>TransNosy — Taxi-brousse · Charte et maquettes : <a href="https://github.com/Fiderana-dev/Taxi_brousse">dépôt du projet</a></footer>
    <script src="<?= $escape($base_url) ?>assets/offline.js" nonce="<?= $escape($csp_nonce) ?>" defer></script>
    <script nonce="<?= $escape($csp_nonce) ?>">
        // Menu mobile : le bouton hamburger (≡) ouvre/ferme la liste des liens.
        (function () {
            var toggle = document.querySelector('.nav-toggle');
            var header = toggle ? toggle.closest('header') : null;
            if (!toggle || !header) return;
            function setOpen(open) {
                header.classList.toggle('is-open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
            }
            toggle.addEventListener('click', function () {
                setOpen(!header.classList.contains('is-open'));
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && header.classList.contains('is-open')) {
                    setOpen(false);
                    toggle.focus();
                }
            });
        })();
        // Protection contre le double envoi et retour visuel immédiat.
        document.addEventListener('submit', function (event) {
            var form = event.target;
            var button = form.querySelector('button[type="submit"], input[type="submit"]');
            if (!button || button.disabled) return;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            var label = button.querySelector('.button-label');
            if (label) label.textContent = 'Traitement…';
        });
    </script>
</body>
</html>
