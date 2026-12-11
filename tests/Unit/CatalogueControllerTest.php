<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CatalogueController;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CatalogueControllerTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        Fixtures::load($this->db);
        $this->session = new Session([
            'test_mode' => true,
            'test_session_id' => 'catalogue-' . bin2hex(random_bytes(4)),
        ]);
    }

    public function testIndexFiltersAreValidatedAndAppliedServerSide(): void
    {
        $app = $this->createApp([
            'q' => 'Antsirabe',
            'categorie' => '1',
            'region' => 'Analamanga',
            'tri' => 'prix',
        ]);
        $app->expects($this->once())->method('render')->with(
            'catalogue/index',
            $this->callback(static function (array $data): bool {
                return $data['search'] === 'Antsirabe'
                    && $data['category_id'] === 1
                    && $data['region'] === 'Analamanga'
                    && $data['sort'] === 'prix'
                    && count($data['trajets']) === 1
                    && (int) $data['trajets'][0]['id_trajet'] === 1
                    && $data['breadcrumbs'][1]['label'] === 'Nos trajets';
            })
        );

        (new CatalogueController($app, $this->db, $this->session, new Flash($this->session)))->index();
    }

    public function testInvalidCategoryRegionAndSortFallBackToSafeValues(): void
    {
        $app = $this->createApp([
            'categorie' => '999',
            'region' => 'Région inexistante',
            'tri' => 'invalide',
        ]);
        $app->expects($this->once())->method('render')->with(
            'catalogue/index',
            $this->callback(static function (array $data): bool {
                return $data['category_id'] === 0
                    && $data['region'] === ''
                    && $data['sort'] === 'distance'
                    && count($data['trajets']) === 3; // le trajet archivé est exclu
            })
        );

        (new CatalogueController($app, $this->db, $this->session, new Flash($this->session)))->index();
    }

    public function testShowRendersDetailWithDeparturesAndHaltsOnMissingRoute(): void
    {
        $app = $this->createApp();
        $app->expects($this->once())->method('render')->with(
            'catalogue/show',
            $this->callback(static function (array $data): bool {
                return (int) $data['trajet']['id_trajet'] === 1
                    && count($data['trajet']['departs']) === 1
                    && $data['breadcrumbs'][0]['url'] === '/';
            })
        );
        (new CatalogueController($app, $this->db, $this->session, new Flash($this->session)))->show(['id' => '1']);

        $missing = $this->createApp();
        $missing->expects($this->once())->method('halt')->with(404);
        (new CatalogueController($missing, $this->db, $this->session, new Flash($this->session)))->show(['id' => '999']);
    }

    /**
     * @param array<string,string> $query
     * @return Engine&MockObject
     */
    private function createApp(array $query = []): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect', 'halt', 'response'])
            ->getMock();
        $app->method('request')->willReturn((object) ['query' => new Collection($query)]);

        return $app;
    }
}
