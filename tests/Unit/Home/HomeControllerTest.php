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

    public function testWelcomeShowsVehicleTypeImagesInFeatureCards(): void
    {
        $base_url = '/';
        $csp_nonce = 'test-nonce';
        $is_authenticated = false;
        $user_role = '';
        $email_verified = false;
        $logout_csrf_token = '';

        ob_start();
        require dirname(__DIR__, 3) . '/app/views/Home/Views/welcome.php';
        $html = (string) ob_get_clean();

        $expectedImages = [
            'petits-groupes-familles.png',
            'groupes-evenements.png',
            'longues-courtes-distances.png',
        ];
        foreach ($expectedImages as $image) {
            $this->assertStringContainsString(
                'src="/assets/images/type-voiture/' . $image . '"',
                $html
            );
            $this->assertFileExists(
                dirname(__DIR__, 3) . '/public/assets/images/type-voiture/' . $image
            );
        }
        $this->assertStringNotContainsString('<!-- <svg viewBox="0 0 160 90"', $html);
        $this->assertStringContainsString('class="header__cta-link" href="/connexion"', $html);
    }
}
