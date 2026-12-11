<?php

$title = 'Changer mon mot de passe — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$errors = isset($errors) && is_array($errors) ? $errors : [];
$error = isset($error) && is_string($error) ? $error : '';
$success = isset($success) && is_string($success) ? $success : '';
$csrf = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

ob_start();
?>
<section class="card">
    <h1>Changer mon mot de passe</h1>
    <?php if ($error !== ''): ?><p role="alert"><span aria-hidden="true">⚠</span> <?= $escape($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p role="status"><span aria-hidden="true">✔</span> <?= $escape($success) ?></p><?php endif; ?>

    <form method="post" action="<?= $escape($base_url . 'profil/mot-de-passe') ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
        <?php if (isset($errors['form'])): ?><p role="alert"><span aria-hidden="true">⚠</span> <?= $escape($errors['form']) ?></p><?php endif; ?>

        <label for="mdp-ancien">Mot de passe actuel</label>
        <input id="mdp-ancien" name="ancien_mdp" type="password" required autocomplete="current-password"
               aria-describedby="mdp-ancien-error" <?= isset($errors['ancien_mdp']) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['ancien_mdp'])): ?><span class="field-error" id="mdp-ancien-error"><?= $escape((string) $errors['ancien_mdp']) ?></span><?php endif; ?>

        <label for="mdp-nouveau">Nouveau mot de passe (8 à 72 caractères)</label>
        <input id="mdp-nouveau" name="nouveau_mdp" type="password" required minlength="8" maxlength="72"
               autocomplete="new-password" aria-describedby="mdp-nouveau-error" <?= isset($errors['nouveau_mdp']) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['nouveau_mdp'])): ?><span class="field-error" id="mdp-nouveau-error"><?= $escape((string) $errors['nouveau_mdp']) ?></span><?php endif; ?>

        <label for="mdp-confirmation">Confirmer le nouveau mot de passe</label>
        <input id="mdp-confirmation" name="confirmation_mdp" type="password" required minlength="8" maxlength="72"
               autocomplete="new-password" aria-describedby="mdp-confirmation-error" <?= isset($errors['confirmation_mdp']) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['confirmation_mdp'])): ?><span class="field-error" id="mdp-confirmation-error"><?= $escape((string) $errors['confirmation_mdp']) ?></span><?php endif; ?>

        <button class="btn btn--primary" type="submit"><span class="button-label">Modifier le mot de passe</span></button>
    </form>
    <p><a href="<?= $escape($base_url . 'profil') ?>">Retour à mon profil</a></p>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/../layout.php';
