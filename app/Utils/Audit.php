<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;

/**
 * Journal des actions sensibles (connexions, réinitialisations, vérifications,
 * changements de statut, suppressions...).
 */
final class Audit
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @param array<string,mixed> $details
     */
    public function log(?int $userId, string $action, string $target, array $details = []): void
    {
        $json = $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE);
        $this->db->runQuery(
            'INSERT INTO journal_actions (id_utilisateur, action, cible, details, created_at)
             VALUES (?, ?, ?, ?, ?)',
            [$userId, $action, $target, $json === false ? null : $json, date('Y-m-d H:i:s')]
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function latest(int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));
        $rows = $this->db->runQuery(
            'SELECT j.id, j.id_utilisateur, j.action, j.cible, j.details, j.created_at,
                    u.nom_utilisateur
             FROM journal_actions j
             LEFT JOIN utilisateur u ON u.id_utilisateur = j.id_utilisateur
             ORDER BY j.id DESC LIMIT ' . $limit
        )->fetchAll();

        return is_array($rows) ? $rows : [];
    }
}
