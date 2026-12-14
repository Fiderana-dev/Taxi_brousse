<?php

$title = 'Tableau de bord — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$period = isset($period) && is_string($period) ? $period : '7j';
$periods = isset($periods) && is_array($periods) ? $periods : [];
$stats = isset($stats) && is_array($stats) ? $stats : [];
$series = isset($series) && is_array($series) ? $series : [];
$alerts = isset($alerts) && is_array($alerts) ? $alerts : [];
$caGlobal = isset($ca_global) && is_numeric($ca_global) ? (float) $ca_global : 0.0;
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$money = static fn(float $value): string => number_format($value, 0, ',', ' ') . ' Ar';

$max = 0;
foreach ($series as $point) {
    $max = max($max, (int) $point['reservations']);
}

ob_start();
?>
<section class="card">
    <h1>Tableau de bord</h1>
    <p>Indicateurs calculés sur les réservations actives (suppression logique exclue). Le total confirmé est identique à celui de la liste des réservations.</p>

    <div class="filter-pills" aria-label="Choix de la période">
        <?php foreach ($periods as $key => $label): ?>
            <a class="filter-pill<?= $key === $period ? ' is-active' : '' ?>"
               href="<?= $escape($base_url . 'admin/dashboard?periode=' . $key) ?>"
               <?= $key === $period ? 'aria-current="true"' : '' ?>><?= $escape((string) $label) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="stats-grid">
        <div class="stat"><span class="label">Réservations du jour</span><div class="value"><?= (int) ($stats['du_jour'] ?? 0) ?></div></div>
        <div class="stat"><span class="label">En attente (non expirées)</span><div class="value"><?= (int) ($stats['en_attente'] ?? 0) ?></div></div>
        <div class="stat"><span class="label">Chiffre d'affaires confirmé</span><div class="value"><?= $escape($money((float) ($stats['ca_confirme'] ?? 0))) ?></div></div>
        <div class="stat"><span class="label">Réservations sur la période</span><div class="value"><?= (int) ($stats['periode'] ?? 0) ?></div></div>
        <div class="stat"><span class="label">CA sur la période</span><div class="value"><?= $escape($money((float) ($stats['ca_periode'] ?? 0))) ?></div></div>
        <div class="stat"><span class="label">Annulées sur la période</span><div class="value"><?= (int) ($stats['annulees'] ?? 0) ?></div></div>
    </div>
</section>

<?php if ($alerts !== []): ?>
<section class="card" aria-labelledby="dashboard-alertes">
    <h2 id="dashboard-alertes">Alertes</h2>
    <ul>
        <?php foreach ($alerts as $alert): ?>
            <li>
                <span aria-hidden="true"><?= $escape((string) ($alert['icon'] ?? '')) ?></span>
                <a href="<?= $escape($base_url . ltrim((string) ($alert['url'] ?? ''), '/')) ?>">
                    <?= $escape((string) ($alert['label'] ?? '')) ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<section class="card">
    <h2>Évolution des réservations</h2>
    <p class="meta">
        <?= $period === 'jour' ? 'Par heure, aujourd’hui' : 'Par jour, sur la période choisie' ?> ·
        hauteur = nombre de réservations · CA total confirmé : <?= $escape($money($caGlobal)) ?>
    </p>
    <?php if ($series === []): ?>
        <div class="empty-state"><strong>Aucune réservation sur cette période.</strong> Les barres apparaîtront dès la première réservation.</div>
    <?php else: ?>
        <div class="chart" role="img" aria-label="Graphique d'évolution du nombre de réservations">
            <?php foreach ($series as $point): ?>
                <?php
                $count = (int) $point['reservations'];
                $level = $max > 0 ? max(1, min(10, (int) ceil($count / $max * 10))) : 1;
                ?>
                <div class="chart__column">
                    <span class="chart__value"><?= $count ?></span>
                    <div class="chart__bar chart__bar--<?= $level ?>"></div>
                    <span class="chart__label"><?= $escape((string) $point['libelle']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <p><a class="btn btn--secondary" href="<?= $escape($base_url . 'admin/reservations') ?>">Voir le détail des réservations</a></p>
    <?php endif; ?>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/../layout.php';
