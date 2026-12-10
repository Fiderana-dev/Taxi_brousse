<?php
$title = 'Détails du type de voiture — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$type = isset($type) && is_array($type) ? $type : [];
$voitures = isset($voitures) && is_array($voitures) ? $voitures : [];
$error = isset($error) && is_string($error) ? $error : '';
$success = isset($success) && is_string($success) ? $success : '';
$csrf = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
ob_start();
?>
<section class="card"><h1><?= $escape((string) ($type['libele'] ?? '')) ?></h1>
<?php if ($error !== ''): ?><p role="alert"><?= $escape($error) ?></p><?php endif; ?>
<?php if ($success !== ''): ?><p role="status"><?= $escape($success) ?></p><?php endif; ?>
<p><strong>Capacité :</strong> <?= (int) ($type['nombre_place_voiture'] ?? 0) ?> places</p>
<p><strong>Nombre de véhicules :</strong> <?= (int) ($type['nombre_voitures'] ?? 0) ?></p>
<p><a href="<?= $escape($base_url) ?>admin/types/<?= (int) ($type['id_type_voiture'] ?? 0) ?>/modifier">Modifier</a></p>
<h2>Véhicules associés</h2>
<?php if ($voitures === []): ?><p>Aucun véhicule associé.</p><?php else: ?><table><thead><tr><th>ID</th><th>Numéro</th></tr></thead><tbody><?php foreach ($voitures as $voiture): ?><tr><td><?= (int) $voiture['id_voiture'] ?></td><td><?= $escape((string) $voiture['num_voiture']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
<form method="post" action="<?= $escape($base_url) ?>admin/types/<?= (int) ($type['id_type_voiture'] ?? 0) ?>/supprimer" onsubmit="return confirm('Supprimer ce type ?');"><input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>"><button type="submit">Supprimer</button></form>
<p><a href="<?= $escape($base_url) ?>admin/types">Retour à la liste</a></p></section>
<?php $content = (string) ob_get_clean(); require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php'; ?>
