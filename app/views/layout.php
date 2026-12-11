<?php

$title = isset($title) && is_string($title) ? $title : 'TransNosy — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$csp_nonce = isset($csp_nonce) && is_string($csp_nonce) ? $csp_nonce : '';
$is_authenticated = isset($is_authenticated) && $is_authenticated === true;
$user_role = isset($user_role) && is_string($user_role) ? $user_role : '';
$logout_csrf_token = isset($logout_csrf_token) && is_string($logout_csrf_token) ? $logout_csrf_token : '';
$body_class = isset($body_class) && is_string($body_class) ? $body_class : '';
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
    <style nonce="<?= $escape($csp_nonce) ?>">
        :root {
            --bg: #0f1419;
            --panel: #1a2332;
            --text: #e7ecf3;
            --muted: #a8b6cc;
            --accent: #7fb2ff;
            --accent-strong: #3d8bfd;
            --success: #8ee6ad;
            --danger: #ffb3b3;
            --border: #2a3548;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            min-height: 100vh;
        }
        a { color: var(--accent); text-decoration: none; }
        a:hover { text-decoration: underline; }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible {
            outline: 2px solid var(--accent); outline-offset: 2px;
        }
        header {
            border-bottom: 1px solid var(--border);
            padding: 0.85rem 1.5rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem 1.5rem;
            align-items: center;
            background: var(--panel);
        }
        header .brand { display: inline-flex; align-items: center; gap: 0.55rem; font-weight: 700; letter-spacing: 0.02em; }
        header .brand svg { width: 1.7rem; height: 1.7rem; color: var(--accent); }
        header nav { display: flex; flex-wrap: wrap; gap: 0.9rem; align-items: center; font-size: 0.95rem; }
        header nav a, header nav .disabled { color: var(--text); }
        header nav .disabled { color: var(--muted); cursor: not-allowed; }
        .profile-icon { display: inline-flex; color: var(--accent); }
        .profile-icon svg { width: 1.4rem; height: 1.4rem; }
        .logout-form { margin: 0; }
        .logout-form button { margin: 0; background: none; border: 0; color: var(--accent); padding: 0; cursor: pointer; font: inherit; }
        main { max-width: 960px; margin: 1.5rem auto; padding: 0 1.5rem; }
        .card {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        h1 { margin-top: 0; font-size: 1.75rem; }
        label { display: block; margin: 1rem 0 0.35rem; }
        input, button, select {
            font: inherit;
            padding: 0.6rem;
            border-radius: 4px;
            border: 1px solid var(--border);
        }
        input, select { display: block; width: 100%; background: #111a27; color: var(--text); }
        input[type="radio"] { display: inline; width: auto; }
        input[type="checkbox"] { display: inline; width: auto; }
        button { margin-top: 1rem; cursor: pointer; }
        button[disabled] { opacity: 0.6; cursor: wait; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; border-bottom: 1px solid var(--border); padding: 0.65rem; }
        .actions { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; }
        [role="alert"] { color: var(--danger); }
        [role="status"] { color: var(--success); }
        .message { border-radius: 6px; padding: 0.6rem 0.8rem; border: 1px solid currentColor; }
        .field-error { display: block; color: var(--danger); font-size: 0.9rem; margin-top: 0.25rem; }
        .breadcrumbs ol { list-style: none; display: flex; flex-wrap: wrap; gap: 0.4rem; margin: 0 0 1rem; padding: 0; font-size: 0.9rem; color: var(--muted); }
        .breadcrumbs li + li::before { content: "›"; margin-right: 0.4rem; }
        .seat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(8rem, 1fr));
            gap: 0.6rem;
            margin: 1rem 0;
        }
        .seat-tile {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 0.25rem;
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 0.7rem;
        }
        .seat-available { cursor: pointer; }
        .seat-unavailable { color: var(--muted); opacity: 0.75; }
        .reservation-confirmation {
            border: 1px solid var(--accent-strong);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        footer { border-top: 1px solid var(--border); color: var(--muted); font-size: 0.85rem; padding: 1rem 1.5rem; text-align: center; }
        @media (max-width: 640px) {
            header { padding: 0.75rem 1rem; }
            main { margin: 1rem auto; padding: 0 1rem; }
            .card { padding: 1rem; }
            table { display: block; overflow-x: auto; }
        }
    </style>
    <link rel="stylesheet" href="<?= $escape($base_url) ?>css/app.css">
    <?= $extra_head ?>
</head>
<body<?= $body_class !== '' ? ' class="' . $escape($body_class) . '"' : '' ?>>
    <header>
        <a class="brand" href="<?= $escape($base_url) ?>" aria-label="TransNosy, accueil">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="2" y="7" width="16" height="9" rx="2"></rect>
                <path d="M18 10h2l2 3v3h-4z"></path>
                <circle cx="7" cy="18" r="2"></circle><circle cx="18" cy="18" r="2"></circle>
            </svg>
            <span>TransNosy</span>
        </a>
        <nav aria-label="Navigation principale">
            <a href="<?= $escape($base_url) ?>">Accueil</a>
            <a href="<?= $escape($base_url) ?>trajets">Nos trajets</a>
            <a href="<?= $escape($base_url) ?>destinations">Destinations</a>
            <a href="<?= $escape($base_url) ?>reservation">Réserver</a>
            <?php if ($is_authenticated): ?>
                <a href="<?= $escape($base_url) ?>mes-reservations">Mes réservations</a>
                <a href="<?= $escape($base_url) ?>profil" class="profile-icon" aria-label="Mon profil" title="Mon profil">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"></circle>
                        <path d="M4 21a8 8 0 0 1 16 0"></path>
                    </svg>
                </a>
                <?php if ($is_manager): ?>
                    <a href="<?= $escape($base_url) ?>admin/dashboard">Tableau de bord</a>
                    <a href="<?= $escape($base_url) ?>admin/trajets">Trajets</a>
                    <a href="<?= $escape($base_url) ?>admin/types">Types</a>
                    <a href="<?= $escape($base_url) ?>admin/reservations">Réservations</a>
                <?php endif; ?>
                <form class="logout-form" method="post" action="<?= $escape($base_url) ?>deconnexion">
                    <input type="hidden" name="csrf_token" value="<?= $escape($logout_csrf_token) ?>">
                    <button type="submit"><span aria-hidden="true">⏻</span> Déconnexion</button>
                </form>
            <?php else: ?>
                <a href="<?= $escape($base_url) ?>connexion">Se connecter</a>
                <a href="<?= $escape($base_url) ?>inscription">S'inscrire</a>
            <?php endif; ?>
        </nav>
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
    <script nonce="<?= $escape($csp_nonce) ?>">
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
