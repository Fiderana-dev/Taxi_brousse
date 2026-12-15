<?php

$title = 'Mon profil — TransNosy';
$base_url = isset($base_url) && is_string($base_url) ? $base_url : '/';
$breadcrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? $breadcrumbs : [];
$profile = isset($profile) && is_array($profile) ? $profile : [];
$isAdmin = isset($is_admin) && $is_admin === true;
$role = isset($role) && is_string($role) ? $role : 'user';
$errors = isset($errors) && is_array($errors) ? $errors : [];
$error = isset($error) && is_string($error) ? $error : '';
$success = isset($success) && is_string($success) ? $success : '';
$csrf = isset($csrf_token) && is_string($csrf_token) ? $csrf_token : '';
$logoutCsrf = isset($logout_csrf_token) && is_string($logout_csrf_token) ? $logout_csrf_token : '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

ob_start();
?>
<section class="card">
    <h1>Mon profil</h1>
    <?php if ($error !== ''): ?><p role="alert"><span aria-hidden="true">⚠</span> <?= $escape($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p role="status"><span aria-hidden="true">✔</span> <?= $escape($success) ?></p><?php endif; ?>
    <p>Rôle actuel : <span class="badge badge--ok"><?= $escape($role) ?></span> (non modifiable depuis ce formulaire).</p>

    <?php if (!$isAdmin): ?>
        <?php $emailVerified = isset($email_verified) && $email_verified === true; ?>
        <?php $pendingEmail = isset($pending_email) && is_string($pending_email) ? $pending_email : ''; ?>
        <p>
            E-mail :
            <span class="badge <?= $emailVerified ? 'badge--ok' : 'badge--warn' ?>">
                <?= $emailVerified ? 'vérifié' : 'à vérifier' ?>
            </span>
            <a href="<?= $escape($base_url . 'verification-email') ?>">Gérer la vérification</a>
        </p>
        <?php if ($pendingEmail !== ''): ?>
            <p class="meta">Adresse en attente de confirmation : <?= $escape($pendingEmail) ?>. L’ancienne adresse reste active.</p>
        <?php endif; ?>
    <?php endif; ?>

    <form method="post" action="<?= $escape($base_url . 'profil') ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
        <?php if (isset($errors['form'])): ?><p role="alert"><span aria-hidden="true">⚠</span> <?= $escape($errors['form']) ?></p><?php endif; ?>

        <label for="profil-nom">Nom</label>
        <input id="profil-nom" name="nom" type="text" maxlength="100" required
               value="<?= $escape((string) ($profile['nom'] ?? '')) ?>"
               aria-describedby="profil-nom-error" <?= isset($errors['nom']) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['nom'])): ?><span class="field-error" id="profil-nom-error"><?= $escape((string) $errors['nom']) ?></span><?php endif; ?>

        <label for="profil-email">Adresse e-mail</label>
        <input id="profil-email" name="email" type="email" maxlength="50" required
               value="<?= $escape((string) ($profile['email'] ?? '')) ?>"
               aria-describedby="profil-email-error" <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['email'])): ?><span class="field-error" id="profil-email-error"><?= $escape((string) $errors['email']) ?></span><?php endif; ?>

        <?php if (!$isAdmin): ?>
            <label for="profil-telephone">Téléphone</label>
            <input id="profil-telephone" name="telephone" type="tel" maxlength="20" required
                   value="<?= $escape((string) ($profile['telephone'] ?? '')) ?>"
                   aria-describedby="profil-telephone-error" <?= isset($errors['telephone']) ? 'aria-invalid="true"' : '' ?>>
            <?php if (isset($errors['telephone'])): ?><span class="field-error" id="profil-telephone-error"><?= $escape((string) $errors['telephone']) ?></span><?php endif; ?>
        <?php endif; ?>

        <button class="btn btn--primary" type="submit"><span class="button-label">Enregistrer</span></button>
    </form>

    <?php $preferences = isset($preferences) && is_array($preferences) ? $preferences : ['langue' => 'fr', 'notifications' => true]; ?>
    <h2><?= $escape(((string) ($preferences['langue'] ?? 'fr') === 'fr') ? 'Préférences' : 'Preferences') ?></h2>
    <form method="post" action="<?= $escape($base_url . 'profil/preferences') ?>">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
        <label for="profil-langue"><?= $escape(((string) ($preferences['langue'] ?? 'fr') === 'fr') ? 'Langue' : 'Language') ?></label>
        <select id="profil-langue" name="langue">
            <option value="fr" <?= ($preferences['langue'] ?? 'fr') === 'fr' ? 'selected' : '' ?>>Français</option>
            <option value="en" <?= ($preferences['langue'] ?? 'fr') === 'en' ? 'selected' : '' ?>>English</option>
        </select>
        <label>
            <input type="checkbox" name="notifications" value="1" <?= ($preferences['notifications'] ?? true) ? 'checked' : '' ?>>
            <?= $escape(((string) ($preferences['langue'] ?? 'fr') === 'fr') ? 'Activer les notifications' : 'Enable notifications') ?>
        </label>
        <button class="btn btn--primary" type="submit"><span class="button-label"><?= $escape(((string) ($preferences['langue'] ?? 'fr') === 'fr') ? 'Enregistrer les préférences' : 'Save preferences') ?></span></button>
    </form>

    <p><a href="<?= $escape($base_url . 'profil/mot-de-passe') ?>">Changer mon mot de passe</a></p>
    <form class="profile-logout-form" method="post" action="<?= $escape($base_url . 'deconnexion') ?>">
        <input type="hidden" name="csrf_token" value="<?= $escape($logoutCsrf) ?>">
        <button class="btn btn--danger" type="submit">Déconnexion</button>
    </form>
</section>
<?php
$content = (string) ob_get_clean();
require __DIR__ . '/../layout.php';
