<?php

declare(strict_types=1);

namespace App\Features\VehicleTypes\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $id_type_voiture
 * @property string $libele
 * @property int $nombre_place_voiture
 * @property string|null $deleted_at
 */
class TypeVoiture extends ActiveRecord
{
    protected string $primaryKey = 'id_type_voiture';

    private SimplePdo $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'type_voiture');
        $this->db = $databaseConnection;
    }

    /** @return array<int,array<string,mixed>> */
    public function listWithVehicleCount(bool $includeDeleted = false): array
    {
        $where = $includeDeleted ? '' : 'WHERE tv.deleted_at IS NULL';
        return $this->db->runQuery(
            'SELECT tv.id_type_voiture, tv.libele, tv.nombre_place_voiture,
                    tv.deleted_at, COUNT(v.id_voiture) AS nombre_voitures
             FROM type_voiture tv
             LEFT JOIN voiture v ON v.id_type_voiture = tv.id_type_voiture
             ' . $where . '
             GROUP BY tv.id_type_voiture, tv.libele, tv.nombre_place_voiture, tv.deleted_at
             ORDER BY tv.libele'
        )->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function details(int $id, bool $includeDeleted = false): ?array
    {
        $where = $includeDeleted ? '' : 'AND tv.deleted_at IS NULL';
        $row = $this->db->runQuery(
            'SELECT tv.id_type_voiture, tv.libele, tv.nombre_place_voiture,
                    tv.deleted_at, COUNT(v.id_voiture) AS nombre_voitures
             FROM type_voiture tv
             LEFT JOIN voiture v ON v.id_type_voiture = tv.id_type_voiture
             WHERE tv.id_type_voiture = ? ' . $where . '
             GROUP BY tv.id_type_voiture, tv.libele, tv.nombre_place_voiture, tv.deleted_at', [$id]
        )->fetch();
        return is_array($row) ? $row : null;
    }

    /** @return array<int,array<string,mixed>> */
    public function vehicles(int $id): array
    {
        return $this->db->runQuery(
            'SELECT id_voiture, num_voiture FROM voiture
             WHERE id_type_voiture = ? ORDER BY num_voiture', [$id]
        )->fetchAll();
    }

    public function typeExists(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) AS total FROM type_voiture
                WHERE lower(libele) = lower(?) AND deleted_at IS NULL';
        $params = [$name];
        if ($excludeId !== null) {
            $sql .= ' AND id_type_voiture <> ?';
            $params[] = $excludeId;
        }
        $row = $this->db->runQuery($sql, $params)->fetch();
        return is_array($row) && (int) $row['total'] > 0;
    }

    public function createType(string $name, int $capacity): int
    {
        $this->db->runQuery(
            'INSERT INTO type_voiture (libele, nombre_place_voiture) VALUES (?, ?)',
            [$name, $capacity]
        );
        return (int) $this->db->lastInsertId();
    }

    public function updateType(int $id, string $name, int $capacity): bool
    {
        $this->db->runQuery(
            'UPDATE type_voiture SET libele = ?, nombre_place_voiture = ? WHERE id_type_voiture = ?',
            [$name, $capacity, $id]
        );
        return true;
    }

    public function vehicleCount(int $id): int
    {
        $row = $this->db->runQuery('SELECT COUNT(*) AS total FROM voiture WHERE id_type_voiture = ?', [$id])->fetch();
        return is_array($row) ? (int) $row['total'] : 0;
    }

    public function deleteType(int $id): bool
    {
        $deleted = $this->db->runQuery(
            'DELETE FROM type_voiture WHERE id_type_voiture=? AND deleted_at IS NOT NULL',
            [$id]
        );
        return $deleted->rowCount() > 0;
    }

    /** Suppression normale : la catégorie disparaît des listes, ses véhicules restent intacts. */
    public function softDelete(int $id): bool
    {
        $row = $this->db->runQuery(
            'UPDATE type_voiture SET deleted_at = CURRENT_TIMESTAMP
             WHERE id_type_voiture = ? AND deleted_at IS NULL',
            [$id]
        );
        return $row->rowCount() > 0;
    }

    public function restore(int $id): bool
    {
        $row = $this->db->runQuery(
            'UPDATE type_voiture SET deleted_at = NULL
             WHERE id_type_voiture = ? AND deleted_at IS NOT NULL',
            [$id]
        );
        return $row->rowCount() > 0;
    }

    /** Suppression normale : la catégorie disparaît des listes, ses véhicules restent intacts. */
    public function softDelete(int $id): bool
    {
        $row = $this->db->runQuery(
            'UPDATE type_voiture SET deleted_at = CURRENT_TIMESTAMP
             WHERE id_type_voiture = ? AND deleted_at IS NULL',
            [$id]
        );
        return $row->rowCount() > 0;
    }

    public function restore(int $id): bool
    {
        $row = $this->db->runQuery(
            'UPDATE type_voiture SET deleted_at = NULL
             WHERE id_type_voiture = ? AND deleted_at IS NOT NULL',
            [$id]
        );
        return $row->rowCount() > 0;
    }
}
