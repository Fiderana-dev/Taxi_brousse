<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\MigrateCommand;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class FutureDeparturesMigrationTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE trajet (
                id_trajet INTEGER PRIMARY KEY,
                id_gare_routier_depart INTEGER NOT NULL,
                id_gare_routier_destinateur INTEGER NOT NULL,
                distance INTEGER NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE voiture (
                id_voiture INTEGER PRIMARY KEY,
                id_type_voiture INTEGER NOT NULL,
                num_voiture TEXT NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE depart_trajet (
                id_depart INTEGER PRIMARY KEY AUTOINCREMENT,
                id_trajet INTEGER NOT NULL,
                id_voiture INTEGER NOT NULL,
                date_depart DATETIME NOT NULL,
                statut_depart VARCHAR(30)
            )'
        );
        $this->db->exec(
            "INSERT INTO trajet
                (id_trajet, id_gare_routier_depart, id_gare_routier_destinateur, distance)
             VALUES (1, 1, 2, 100), (2, 1, 3, 200)"
        );
        $this->db->exec(
            "INSERT INTO voiture (id_voiture, id_type_voiture, num_voiture)
             VALUES (1, 1, 'T1'), (2, 1, 'T2')"
        );
        $this->db->exec(
            "INSERT INTO depart_trajet
                (id_trajet, id_voiture, date_depart, statut_depart)
             VALUES (1, 1, datetime('now', '-1 day'), 'prevu')"
        );
    }

    public function testAddsOneFutureDeparturePerRouteWithoutDuplicates(): void
    {
        $path = dirname(__DIR__, 2) . '/migrations/20261209170000_future_departures.sql';

        $this->applySqlFile($path);
        $this->applySqlFile($path);

        $count = $this->db->fetchField(
            "SELECT COUNT(*) FROM depart_trajet
             WHERE date(date_depart) = date('now', '+1 day')"
        );

        $this->assertSame(2, (int) $count);
        $this->assertSame(
            1,
            (int) $this->db->fetchField(
                "SELECT COUNT(*) FROM depart_trajet
                 WHERE id_trajet = 1 AND date(date_depart) = date('now', '+1 day')"
            )
        );
        $this->assertSame(
            1,
            (int) $this->db->fetchField(
                "SELECT COUNT(*) FROM depart_trajet
                 WHERE id_trajet = 2 AND date(date_depart) = date('now', '+1 day')"
            )
        );
    }

    private function applySqlFile(string $path): void
    {
        $sql = file_get_contents($path);
        $this->assertNotFalse($sql, 'Unable to read SQL file: ' . $path);

        $command = new MigrateCommand([]);
        $splitSql = new ReflectionMethod(MigrateCommand::class, 'splitSql');
        $splitSql->setAccessible(true);

        /** @var array<int,string> $statements */
        $statements = $splitSql->invoke($command, $sql);
        foreach ($statements as $statement) {
            $this->db->exec($statement);
        }
    }
}
