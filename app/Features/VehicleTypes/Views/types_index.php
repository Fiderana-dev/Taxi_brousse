<?php
$title = 'Types de voitures — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$types = isset($types) && is_array($types) ? $types : [];
$success = isset($success) && is_string($success) ? $success : '';
ob_start();
?>
<section class="card">
    <h1>Types de voitures</h1>
    <?php if ($success !== ''): ?><p role="status"><?= $escape($success) ?></p><?php endif; ?>
    <p><a href="<?= $escape($base_url) ?>admin/types/nouveau">Ajouter un type</a></p>
    <table><thead><tr><th>ID</th><th>Nom</th><th>Places</th><th>Véhicules</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($types as $type): ?>
        <tr><td><?= (int) $type['id_type_voiture'] ?></td><td><?= $escape((string) $type['libele']) ?></td><td><?= (int) $type['nombre_place_voiture'] ?></td><td><?= (int) $type['nombre_voitures'] ?></td><td><a href="<?= $escape($base_url) ?>admin/types/<?= (int) $type['id_type_voiture'] ?>">Détails</a></td></tr>
    <?php endforeach; ?>
    </tbody></table>
</section>
<?php $content = (string) ob_get_clean(); require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php'; ?>
