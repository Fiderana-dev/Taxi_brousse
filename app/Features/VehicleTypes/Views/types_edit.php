<?php
$title = 'Modifier un type de voiture — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$old = isset($old) && is_array($old) ? $old : [];
$error = isset($error) && is_string($error) ? $error : '';
$csrf = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$id = (int) ($old['id'] ?? 0);
ob_start();
?>
<section class="card"><h1>Modifier le type #<?= $id ?></h1>
<?php if ($error !== ''): ?><p role="alert"><?= $escape($error) ?></p><?php endif; ?>
<form method="post" action="<?= $escape($base_url) ?>admin/types/<?= $id ?>/modifier">
<input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
<label for="libele">Nom du type</label><input id="libele" name="libele" maxlength="100" value="<?= $escape((string) ($old['libele'] ?? '')) ?>" required>
<label for="nombre_place">Nombre de places</label><input id="nombre_place" name="nombre_place" type="number" min="1" step="1" value="<?= $escape((string) ($old['nombre_place'] ?? '')) ?>" required>
<button type="submit">Enregistrer</button>
</form><p><a href="<?= $escape($base_url) ?>admin/types/<?= $id ?>">Retour aux détails</a></p></section>
<?php $content = (string) ob_get_clean(); require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php'; ?>
