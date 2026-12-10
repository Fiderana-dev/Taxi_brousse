<?php

declare(strict_types=1);

namespace App\Features\Admin\Model;

use flight\ActiveRecord;

/**
 * @property int $id_admin
 * @property string $nom_admin
 * @property string $email_admin
 * @property string $mdp_admin
 */
class Admin extends ActiveRecord
{
    protected string $primaryKey = 'id_admin';

    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'admin');
    }

    public function findByEmail(string $email): ?self
    {
        $this->eq('email_admin', $email);

        /** @var self $admin */
        $admin = $this->first();
        return $admin->isHydrated() ? $admin : null;
    }

    public function isValidId(int $adminId): bool
    {
        if ($adminId < 1) {
            return false;
        }

        $this->eq('id_admin', $adminId);
        return $this->first()->isHydrated();
    }

    public function verifyPassword(string $password): bool
    {
        if (!$this->isHydrated()) {
            return false;
        }

        $storedPassword = (string) $this->mdp_admin;
        if (!password_verify($password, $storedPassword)) {
            return false;
        }

        if (password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
            $this->updateAttribute('mdp_admin', password_hash($password, PASSWORD_DEFAULT));
        }

        return true;
    }
}
