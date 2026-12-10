<?php
$title = 'Gestion des trajets — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$trajets = isset($trajets) && is_array($trajets) ? $trajets : [];
$success = isset($success) && is_string($success) ? $success : '';
ob_start();
?>
<section class="card">
    <h1>Gestion des trajets</h1>
    <?php if ($success !== ''): ?><p role="status"><?= $escape($success) ?></p><?php endif; ?>
    <p><a href="<?= $escape($base_url) ?>admin/trajets/nouveau">Ajouter un trajet</a></p>
    <table>
        <thead><tr><th>ID</th><th>Départ</th><th>Destination</th><th>Distance</th><th>Tarif actuel</th><th>Départs</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($trajets as $trajet): ?>
            <tr>
                <td><?= (int) $trajet['id_trajet'] ?></td>
                <td><?= $escape((string) $trajet['gare_depart']) ?></td>
                <td><?= $escape((string) $trajet['gare_arrivee']) ?></td>
                <td><?= $escape((string) $trajet['distance']) ?> km</td>
                <td><?= $trajet['tarif_actuel'] === null ? '—' : $escape(number_format((float) $trajet['tarif_actuel'], 0, ',', ' ')) . ' Ar' ?></td>
                <td><?= (int) $trajet['nombre_departs'] ?></td>
                <td><a href="<?= $escape($base_url) ?>admin/trajets/<?= (int) $trajet['id_trajet'] ?>">Détails</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php $content = (string) ob_get_clean(); require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php'; ?>
