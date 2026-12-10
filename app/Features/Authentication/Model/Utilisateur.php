<?php

declare(strict_types=1);

namespace App\Features\Authentication\Model;

use flight\ActiveRecord;
use PDOException;

/**
 * @property int $id_utilisateur
 * @property string $nom_utilisateur
 * @property string $email_utilisateur
 * @property string $telephone_utilisateur
 * @property string $mdp_utilisateur
 * @property int $status_utilisateur
 */
class Utilisateur extends ActiveRecord
{
    protected string $primaryKey = 'id_utilisateur';

    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'utilisateur');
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

    private function isUniqueConstraintViolation(PDOException $exception): bool
    {
        $errorInfo = $exception->errorInfo;
        if (!is_array($errorInfo) || ($errorInfo[0] ?? null) !== '23000') {
            return false;
        }

        return in_array((int) ($errorInfo[1] ?? 0), [19, 1062], true);
    }
}
