<?php
$title = 'Modifier un trajet — Taxi-Brousse';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$gares = isset($gares) && is_array($gares) ? $gares : [];
$old = isset($old) && is_array($old) ? $old : [];
$error = isset($error) && is_string($error) ? $error : '';
$csrf = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$id = (int) ($old['id'] ?? 0);
ob_start();
?>
<section class="card">
    <h1>Modifier le trajet #<?= $id ?></h1>
    <?php if ($error !== ''): ?><p role="alert"><?= $escape($error) ?></p><?php endif; ?>
    <form method="post" action="<?= $escape($base_url) ?>admin/trajets/<?= $id ?>/modifier">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
        <label for="depart">Gare de départ</label><select id="depart" name="depart" required><?php foreach ($gares as $gare): ?><option value="<?= (int) $gare['id_gare_routier'] ?>" <?= ($old['depart'] ?? '') === (string) $gare['id_gare_routier'] ? 'selected' : '' ?>><?= $escape((string) $gare['libele']) ?></option><?php endforeach; ?></select>
        <label for="arrivee">Gare d’arrivée</label><select id="arrivee" name="arrivee" required><?php foreach ($gares as $gare): ?><option value="<?= (int) $gare['id_gare_routier'] ?>" <?= ($old['arrivee'] ?? '') === (string) $gare['id_gare_routier'] ? 'selected' : '' ?>><?= $escape((string) $gare['libele']) ?></option><?php endforeach; ?></select>
        <label for="distance">Distance (km)</label><input id="distance" name="distance" type="number" min="1" step="1" value="<?= $escape((string) ($old['distance'] ?? '')) ?>" required>
        <label for="tarif">Nouveau tarif (laisser vide pour ne pas modifier)</label><input id="tarif" name="tarif" type="number" min="0.01" step="0.01" value="<?= $escape((string) ($old['tarif'] ?? '')) ?>">
        <button type="submit">Enregistrer</button>
    </form>
    <p><a href="<?= $escape($base_url) ?>admin/trajets/<?= $id ?>">Retour aux détails</a></p>
</section>
<?php $content = (string) ob_get_clean(); require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Shared' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php'; ?>
