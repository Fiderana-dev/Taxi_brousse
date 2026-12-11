<?php

$title = 'Accueil — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = [];
$success = isset($flash_success) && is_string($flash_success) ? $flash_success : '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

ob_start();
?>
<section class="card">
    <h1>Bienvenue chez TransNosy</h1>
    <p>Trouvez une place de taxi-brousse entre les gares routières de Madagascar, choisissez votre départ et réservez vos places en quelques clics.</p>
    <?php if ($success !== ''): ?><p role="status"><span aria-hidden="true">✔</span> <?= $escape($success) ?></p><?php endif; ?>
    <div class="actions">
        <a class="btn btn--primary" href="<?= $escape($base_url) ?>trajets">Découvrir nos trajets</a>
        <a class="btn btn--secondary" href="<?= $escape($base_url) ?>destinations">Voir les destinations</a>
        <a class="btn btn--quiet" href="<?= $escape($base_url) ?>reservation">Réserver</a>
    </div>
</section>

<section class="grid-3">
    <article class="tile">
        <h2>1. Choisissez votre trajet</h2>
        <p class="meta">Filtrez par région, catégorie de véhicule ou tarif, depuis le catalogue public.</p>
    </article>
    <article class="tile">
        <h2>2. Sélectionnez vos places</h2>
        <p class="meta">Les places occupées sont bloquées et le prix unitaire est figé au moment de la réservation.</p>
    </article>
    <article class="tile">
        <h2>3. Suivez votre réservation</h2>
        <p class="meta">Retrouvez vos réservations, leur statut et le détail de chaque place dans votre espace client.</p>
    </article>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/layout.php';
