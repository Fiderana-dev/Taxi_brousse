<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\MigrateCommand;
use App\Model\Reservation;
use App\Model\Trajet;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class Level2MigrationAndScaleTest extends TestCase
{
    public function testSoftDeleteMigrationAddsColumnsAndIndexesToAnOldSchema(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE trajet (id_trajet INTEGER PRIMARY KEY, distance INTEGER)');
        $db->exec('CREATE TABLE type_voiture (id_type_voiture INTEGER PRIMARY KEY, libele TEXT)');
        $db->exec('CREATE TABLE reservation (id_reservation INTEGER PRIMARY KEY, statut_reservation TEXT, date_reservation TEXT)');

        $sql = (string) file_get_contents(dirname(__DIR__, 2)
            . '/migrations/20261211100000_level2_soft_delete.sql');
        $splitSql = new ReflectionMethod(MigrateCommand::class, 'splitSql');
        $splitSql->setAccessible(true);
        /** @var array<int,string> $statements */
        $statements = $splitSql->invoke(new MigrateCommand([]), $sql);
        foreach ($statements as $statement) {
            $db->exec($statement);
        }

        foreach (['trajet', 'type_voiture', 'reservation'] as $table) {
            $columns = $db->runQuery('PRAGMA table_info(' . $table . ')')->fetchAll();
            $names = array_column($columns, 'name');
            $this->assertContains('deleted_at', $names);
        }
        $indexes = $db->runQuery("SELECT name FROM sqlite_master WHERE type = 'index' AND name LIKE 'idx_%'")->fetchAll();
        $this->assertCount(4, $indexes);
    }

    public function testFiltersStayFastWithManyRows(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        Fixtures::load($db);

        $insert = $db->prepare(
            'INSERT INTO reservation
                (id_utilisateur, id_depart, nombre_place_reservation, montant_reservation,
                 statut_reservation, expires_at)
             VALUES (1, 1, 1, 8000, ?, NULL)'
        );
        for ($i = 0; $i < 1500; $i++) {
            $insert->execute([$i % 2 === 0 ? 'confirmée' : 'annulée']);
        }

        $start = microtime(true);
        $reservations = new Reservation($db);
        $rows = $reservations->listAll('confirmée', '', 'recent', 'Client A');
        $catalogue = (new Trajet($db))->catalogRows('Antananarivo', 0, '', 'prix');
        $duration = microtime(true) - $start;

        $this->assertGreaterThan(700, count($rows));
        $this->assertGreaterThan(0, count($catalogue));
        $this->assertLessThan(2.0, $duration, 'Les filtres doivent rester côté serveur et rapides.');
    }
}
