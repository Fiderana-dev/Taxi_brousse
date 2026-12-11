<?php

$title = 'Nos trajets — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$csp_nonce = isset($csp_nonce) && is_string($csp_nonce) ? $csp_nonce : '';
$is_authenticated = isset($is_authenticated) && $is_authenticated === true;
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$trajets = isset($trajets) && is_array($trajets) ? $trajets : [];
$categories = isset($categories) && is_array($categories) ? $categories : [];
$regions = isset($regions) && is_array($regions) ? $regions : [];
$search = isset($search) && is_string($search) ? $search : '';
$categoryId = isset($category_id) && is_int($category_id) ? $category_id : 0;
$region = isset($region) && is_string($region) ? $region : '';
$sort = isset($sort) && is_string($sort) ? $sort : 'distance';
$success = isset($success) && is_string($success) ? $success : '';
$error = isset($error) && is_string($error) ? $error : '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

/** @param array<string,string|int> $params */
$url = static fn(array $params): string => $escape($base_url . 'trajets?' . http_build_query($params));
$sortOptions = ['distance' => 'Distance', 'prix' => 'Tarif', 'nom' => 'Destination'];

ob_start();
?>
<section class="card">
    <h1>Nos trajets</h1>
    <p>Le catalogue des liaisons desservies, avec leur catégorie de véhicule, leur tarif et les places encore libres.</p>

    <form id="catalogue-search" class="filters" method="get" action="<?= $escape($base_url . 'trajets') ?>">
        <div>
            <label for="catalogue-q">Rechercher une gare</label>
            <input id="catalogue-q" type="search" name="q" value="<?= $escape($search) ?>"
                   placeholder="Ex. Antsirabe" maxlength="80" autocomplete="off">
        </div>
        <div>
            <label for="catalogue-region">Région de départ</label>
            <select id="catalogue-region" name="region">
                <option value="">Toutes les régions</option>
                <?php foreach ($regions as $item): ?>
                    <option value="<?= $escape((string) $item) ?>"<?= $item === $region ? ' selected' : '' ?>><?= $escape((string) $item) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="catalogue-categorie">Catégorie</label>
            <select id="catalogue-categorie" name="categorie">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id_type_voiture'] ?>"<?= (int) $category['id_type_voiture'] === $categoryId ? ' selected' : '' ?>>
                        <?= $escape((string) $category['libele']) ?> (<?= (int) $category['nombre_place_voiture'] ?> places)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="catalogue-tri">Tri</label>
            <select id="catalogue-tri" name="tri">
                <?php foreach ($sortOptions as $key => $label): ?>
                    <option value="<?= $escape($key) ?>"<?= $key === $sort ? ' selected' : '' ?>><?= $escape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn--primary" type="submit"><span class="button-label">Filtrer</span></button>
    </form>

    <?php if ($error !== ''): ?><p role="alert"><span aria-hidden="true">⚠</span> <?= $escape($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p role="status"><span aria-hidden="true">✔</span> <?= $escape($success) ?></p><?php endif; ?>

    <?php if ($trajets === []): ?>
        <div class="empty-state">
            <strong>Aucun trajet ne correspond à votre recherche.</strong>
            Essayez une autre gare, une autre région ou <a href="<?= $escape($base_url . 'trajets') ?>">réinitialisez les filtres</a>.
        </div>
    <?php else: ?>
        <p><?= count($trajets) ?> trajet<?= count($trajets) > 1 ? 's' : '' ?> disponible<?= count($trajets) > 1 ? 's' : '' ?>.</p>
        <div class="grid-3">
            <?php foreach ($trajets as $trajet): ?>
                <?php
                $fare = $trajet['tarif_actuel'];
                $fareText = is_numeric($fare)
                    ? number_format((float) $fare, 0, ',', ' ') . ' Ar'
                    : 'Tarif sur demande';
                ?>
                <article class="tile">
                    <span class="badge badge--wait"><?= $escape((string) ($trajet['categorie'] ?? 'Catégorie à définir')) ?></span>
                    <h2>
                        <a href="<?= $escape($base_url . 'trajets/' . (int) $trajet['id_trajet']) ?>">
                            <?= $escape(App\Model\Trajet::cityName((string) $trajet['gare_depart'])) ?>
                            → <?= $escape(App\Model\Trajet::cityName((string) $trajet['gare_arrivee'])) ?>
                        </a>
                    </h2>
                    <p class="meta">
                        <?= (int) $trajet['distance'] ?> km ·
                        <?= (int) ($trajet['places'] ?? 0) ?> places par véhicule ·
                        <?= (int) $trajet['departs_a_venir'] ?> départ(s) à venir
                    </p>
                    <p><strong><?= $escape($fareText) ?></strong> la place</p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<script nonce="<?= $escape($csp_nonce) ?>">
    // Recherche avec délai de déclenchement (350 ms) et paramètres conservés dans l'adresse.
    (function () {
        var input = document.getElementById('catalogue-q');
        var form = document.getElementById('catalogue-search');
        if (!input || !form) return;
        var timer;
        input.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () { form.submit(); }, 350);
        });
    })();
</script>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/../layout.php';
