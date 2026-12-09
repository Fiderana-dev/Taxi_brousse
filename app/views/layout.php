<?php

$title = isset($title) && is_string($title) ? $title : 'Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$csp_nonce = isset($csp_nonce) && is_string($csp_nonce) ? $csp_nonce : '';
$is_authenticated = isset($is_authenticated) && $is_authenticated === true;
$body_class = isset($body_class) && is_string($body_class) ? $body_class : '';
$extra_head = isset($extra_head) && is_string($extra_head) ? $extra_head : '';
$content = isset($content) && is_string($content) ? $content : '';
$escape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($title) ?></title>
    <style nonce="<?= $escape($csp_nonce) ?>">
        :root {
            --bg: #0f1419;
            --panel: #1a2332;
            --text: #e7ecf3;
            --muted: #8b9bb4;
            --accent: #3d8bfd;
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
        header {
            border-bottom: 1px solid var(--border);
            padding: 1rem 1.5rem;
            display: flex;
            gap: 1.5rem;
            align-items: center;
            background: var(--panel);
        }
        header .brand { font-weight: 700; letter-spacing: 0.02em; }
        header nav { display: flex; gap: 1rem; align-items: center; font-size: 0.95rem; }
        header nav a, header nav .disabled { color: var(--text); }
        header nav .disabled { color: var(--muted); cursor: not-allowed; }
        .profile-icon { display: inline-flex; color: var(--text); }
        .profile-icon svg { width: 1.4rem; height: 1.4rem; }
        main { max-width: 720px; margin: 2rem auto; padding: 0 1.5rem; }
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
        input, select { display: block; width: 100%; }
        input[type="radio"] { display: inline; width: auto; }
        input[type="checkbox"] { display: inline; width: auto; }
        button { margin-top: 1rem; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; border-bottom: 1px solid var(--border); padding: 0.65rem; }
        .actions { display: flex; gap: 0.75rem; align-items: center; }
        [role="alert"] { color: #ff9a9a; }
        [role="status"] { color: #90d5a5; }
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
        .seat-unavailable { color: var(--muted); opacity: 0.65; }
        .reservation-confirmation {
            border: 1px solid var(--accent);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
    </style>
    <?= $extra_head ?>
</head>
<body<?= $body_class !== '' ? ' class="' . $escape($body_class) . '"' : '' ?>>
    <header>
        <div class="brand">Taxi-Brousse</div>
        <nav aria-label="Navigation principale">
            <a href="<?= $escape($base_url) ?>">Accueil</a>
            <?php if ($is_authenticated): ?>
                <a href="<?= $escape($base_url) ?>reservation">Réserver</a>
            <?php else: ?>
                <span class="disabled" aria-disabled="true">Réserver</span>
            <?php endif; ?>
            <a href="<?= $escape($base_url) ?>destinations">Destinations</a>
            <span class="disabled" aria-disabled="true">Offre</span>
            <?php if ($is_authenticated): ?>
                <span class="profile-icon" role="img" aria-label="Profil" title="Profil">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"></circle>
                        <path d="M4 21a8 8 0 0 1 16 0"></path>
                    </svg>
                </span>
                <a href="<?= $escape($base_url) ?>admin/trajets">Admin trajets</a>
                <a href="<?= $escape($base_url) ?>admin/types">Admin types</a>
            <?php else: ?>
                <a href="<?= $escape($base_url) ?>connexion">Se connecter</a>
            <?php endif; ?>
        </nav>
    </header>
    <main><?= $content ?></main>
</body>
</html>
