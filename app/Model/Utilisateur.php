<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use PDOException;

/**
 * @property int $id_utilisateur
 * @property string $nom_utilisateur
 * @property string $email_utilisateur
 * @property string $telephone_utilisateur
 * @property string $mdp_utilisateur
 * @property int $status_utilisateur
 * @property string|null $email_verified_at
 * @property string|null $pending_email
 * @property string|null $verification_token_hash
 * @property string|null $verification_expires_at
 * @property string|null $reset_token_hash
 * @property string|null $reset_expires_at
 */
class Utilisateur extends ActiveRecord
{
    protected string $primaryKey = 'id_utilisateur';

    /** @var SimplePdo */
    private $db;

    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'utilisateur');
        if ($databaseConnection instanceof SimplePdo) {
            $this->db = $databaseConnection;
        }
    }

    public function findByEmail(string $email, bool $activeOnly = true): ?self
    {
        $this->eq('email_utilisateur', $email);
        if ($activeOnly) {
            $this->eq('status_utilisateur', 1);
        }

        /** @var self $user */
        $user = $this->first();
        return $user->isHydrated() ? $user : null;
    }

    public function findById(int $id): ?self
    {
        if ($id < 1) {
            return null;
        }

        $this->eq('id_utilisateur', $id);

        /** @var self $user */
        $user = $this->first();
        return $user->isHydrated() ? $user : null;
    }

    public function isActiveId(int $userId): bool
    {
        if ($userId < 1) {
            return false;
        }

        $this->eq('id_utilisateur', $userId);
        $this->eq('status_utilisateur', 1);

        return $this->first()->isHydrated();
    }

    public function verifyPassword(string $password): bool
    {
        if (!$this->isHydrated()) {
            return false;
        }

        $storedPassword = (string) $this->mdp_utilisateur;
        $passwordInfo = password_get_info($storedPassword);
        $isLegacyPlaintext = !isset($passwordInfo['algo'])
            || $passwordInfo['algo'] === 0;
        $isValid = $isLegacyPlaintext
            ? hash_equals($storedPassword, $password)
            : password_verify($password, $storedPassword);

        if (!$isValid) {
            return false;
        }

        if ($isLegacyPlaintext || password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
            $this->updateAttribute('mdp_utilisateur', password_hash($password, PASSWORD_DEFAULT));
        }

        return true;
    }

    public function createAccount(
        string $name,
        string $email,
        string $phone,
        string $password
    ): bool {
        $this->copyFrom([
            'nom_utilisateur' => $name,
            'email_utilisateur' => $email,
            'telephone_utilisateur' => $phone,
            'mdp_utilisateur' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        try {
            $this->insert();
            return true;
        } catch (PDOException $exception) {
            if (!$this->isUniqueConstraintViolation($exception)) {
                throw $exception;
            }

            return false;
        }
    }

    /** @return array<string,mixed>|null */
    public function profile(int $id): ?array
    {
        $row = $this->db->runQuery(
            'SELECT id_utilisateur, nom_utilisateur, email_utilisateur, telephone_utilisateur
             FROM utilisateur WHERE id_utilisateur = ?',
            [$id]
        )->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Seuls nom / e-mail / téléphone sont acceptés : aucun champ « rôle » ne
     * peut arriver jusqu'ici (liste blanche explicite).
     */
    public function updateProfile(int $id, string $name, string $email, string $phone): bool
    {
        try {
            $row = $this->db->runQuery(
                'UPDATE utilisateur
                 SET nom_utilisateur = ?, email_utilisateur = ?, telephone_utilisateur = ?
                 WHERE id_utilisateur = ?',
                [$name, $email, $phone, $id]
            );
            return $row->rowCount() > 0;
        } catch (PDOException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                return false;
            }

            throw $exception;
        }
    }

    public function emailExists(string $email, int $excludeId): bool
    {
        $row = $this->db->runQuery(
            'SELECT COUNT(*) AS total FROM utilisateur
             WHERE lower(email_utilisateur) = lower(?) AND id_utilisateur <> ?',
            [$email, $excludeId]
        )->fetch();

        return is_array($row) && (int) $row['total'] > 0;
    }

    /** Vérifie l'ancien mot de passe avant d'enregistrer le nouveau (hashé). */
    public function changePassword(int $id, string $current, string $new): bool
    {
        $user = $this->findById($id);
        if ($user === null || !$user->verifyPassword($current)) {
            return false;
        }

        return $this->savePassword('utilisateur', 'id_utilisateur', $id, $new);
    }

    /** @return array<string,mixed>|null */
    public function adminProfile(int $adminId): ?array
    {
        $row = $this->db->runQuery(
            'SELECT id_admin, nom_admin, email_admin FROM admin WHERE id_admin = ?',
            [$adminId]
        )->fetch();

        return is_array($row) ? $row : null;
    }

    public function updateAdminProfile(int $adminId, string $name, string $email): bool
    {
        try {
            $row = $this->db->runQuery(
                'UPDATE admin SET nom_admin = ?, email_admin = ? WHERE id_admin = ?',
                [$name, $email, $adminId]
            );
            return $row->rowCount() > 0;
        } catch (PDOException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                return false;
            }

            throw $exception;
        }
    }

    public function adminEmailExists(string $email, int $excludeId): bool
    {
        $row = $this->db->runQuery(
            'SELECT COUNT(*) AS total FROM admin
             WHERE lower(email_admin) = lower(?) AND id_admin <> ?',
            [$email, $excludeId]
        )->fetch();

        return is_array($row) && (int) $row['total'] > 0;
    }

    public function changeAdminPassword(int $adminId, string $current, string $new): bool
    {
        $row = $this->db->runQuery('SELECT mdp_admin FROM admin WHERE id_admin = ?', [$adminId])->fetch();
        if (!is_array($row) || !password_verify($current, (string) $row['mdp_admin'])) {
            return false;
        }

        return $this->savePassword('admin', 'id_admin', $adminId, $new);
    }

    private function savePassword(string $table, string $primaryKey, int $id, string $new): bool
    {
        // $table et $primaryKey sont des littéraux internes, jamais des données requête.
        $row = $this->db->runQuery(
            'UPDATE ' . $table . ' SET '
                . ($table === 'admin' ? 'mdp_admin' : 'mdp_utilisateur')
                . ' = ? WHERE ' . $primaryKey . ' = ?',
            [password_hash($new, PASSWORD_DEFAULT), $id]
        );

        return $row->rowCount() > 0;
    }

    // -----------------------------------------------------------------------
    // Niveau 3 — réinitialisation de mot de passe et vérification d'e-mail
    // -----------------------------------------------------------------------

    public function startPasswordReset(string $email, string $tokenHash, string $expiresAt): bool
    {
        $row = $this->db->runQuery(
            'UPDATE utilisateur SET reset_token_hash = ?, reset_expires_at = ?
             WHERE lower(email_utilisateur) = lower(?) AND status_utilisateur = 1',
            [$tokenHash, $expiresAt, $email]
        );

        return $row->rowCount() > 0;
    }

    public function findByResetHash(string $tokenHash): ?self
    {
        $this->eq('reset_token_hash', $tokenHash);
        $this->eq('status_utilisateur', 1);

        /** @var self $user */
        $user = $this->first();
        if (!$user->isHydrated() || \App\Utils\Tokens::isExpired($user->reset_expires_at)) {
            return null;
        }

        return $user;
    }

    public function clearResetToken(int $id): void
    {
        $this->db->runQuery(
            'UPDATE utilisateur SET reset_token_hash = NULL, reset_expires_at = NULL
             WHERE id_utilisateur = ?',
            [$id]
        );
    }

    public function savePasswordHash(int $id, string $hash): bool
    {
        $row = $this->db->runQuery(
            'UPDATE utilisateur SET mdp_utilisateur = ? WHERE id_utilisateur = ?',
            [$hash, $id]
        );

        return $row->rowCount() > 0;
    }

    public function isVerified(int $id): bool
    {
        $row = $this->db->runQuery(
            'SELECT email_verified_at FROM utilisateur WHERE id_utilisateur = ?',
            [$id]
        )->fetch();

        return is_array($row) && $row['email_verified_at'] !== null && $row['email_verified_at'] !== '';
    }

    public function pendingEmail(int $id): ?string
    {
        $row = $this->db->runQuery(
            'SELECT pending_email FROM utilisateur WHERE id_utilisateur = ?',
            [$id]
        )->fetch();

        return is_array($row) && $row['pending_email'] !== null && $row['pending_email'] !== ''
            ? (string) $row['pending_email']
            : null;
    }

    /** Adresse à vérifier : nouvelle adresse en attente ou adresse courante. */
    public function verificationEmail(int $id): string
    {
        $row = $this->db->runQuery(
            'SELECT COALESCE(pending_email, email_utilisateur) AS email
             FROM utilisateur WHERE id_utilisateur = ?',
            [$id]
        )->fetch();

        return is_array($row) ? (string) $row['email'] : '';
    }

    public function startEmailVerification(int $id, string $email, string $tokenHash, string $expiresAt): bool
    {
        $row = $this->db->runQuery(
            'UPDATE utilisateur
             SET pending_email = ?, verification_token_hash = ?, verification_expires_at = ?,
                 email_verified_at = NULL
             WHERE id_utilisateur = ?',
            [$email, $tokenHash, $expiresAt, $id]
        );

        return $row->rowCount() > 0;
    }

    public function findByVerificationHash(string $tokenHash): ?self
    {
        $this->eq('verification_token_hash', $tokenHash);
        $this->eq('status_utilisateur', 1);

        /** @var self $user */
        $user = $this->first();
        if (!$user->isHydrated() || \App\Utils\Tokens::isExpired($user->verification_expires_at)) {
            return null;
        }

        return $user;
    }

    public function completeVerification(int $id): bool
    {
        $row = $this->db->runQuery(
            'UPDATE utilisateur
             SET email_utilisateur = COALESCE(pending_email, email_utilisateur),
                 pending_email = NULL,
                 verification_token_hash = NULL,
                 verification_expires_at = NULL,
                 email_verified_at = ?
             WHERE id_utilisateur = ?',
            [date('Y-m-d H:i:s'), $id]
        );

        return $row->rowCount() > 0;
    }

    private function isUniqueConstraintViolation(PDOException $exception): bool
    {
        $errorInfo = $exception->errorInfo;
        if (!is_array($errorInfo) || ($errorInfo[0] ?? null) !== '23000') {
            return false;
        }

        return in_array((int) ($errorInfo[1] ?? 0), [19, 1062], true);
    }
}
