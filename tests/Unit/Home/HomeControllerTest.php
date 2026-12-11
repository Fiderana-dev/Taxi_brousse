<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Features\Home\Controller\HomeController;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class HomeControllerTest extends TestCase
{
    public function testIndexRendersWelcomeViaEngine(): void
    {
        // render() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'Home/Views/welcome',
                $this->callback(static function (array $data): bool {
                    return array_key_exists('is_authenticated', $data)
                        && $data['is_authenticated'] === false;
                })
            );

        $session = new Session(['test_mode' => true, 'test_session_id' => 'home-controller']);
        $controller = new HomeController($app, $session);
        $controller->index();
    }
}
