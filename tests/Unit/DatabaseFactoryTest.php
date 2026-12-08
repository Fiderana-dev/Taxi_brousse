<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class DatabaseFactoryTest extends TestCase
{
    public function ConnectionTaxiBrousseDatabase(): void
    {
        /** @var array<string,mixed> $values */
        $values = require __DIR__ . '/../../app/config/config_sample.php';
        $config = new Config($values);

        $dbPath = (string) $config->get('database.file_path');
        $this->assertSame('sqlite', $config->get('database.driver'));
        $this->assertFileExists($dbPath);

        $db = DatabaseFactory::create($config);

        $this->assertInstanceOf(SimplePdo::class, $db);
        $this->assertSame(
            'utilisateur',
            $db->fetchField("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'utilisateur'")
        );
    }
}
