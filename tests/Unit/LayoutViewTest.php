<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class LayoutViewTest extends TestCase
{
    public function testReservationLinkIsClickableForGuests(): void
    {
        $html = $this->renderLayout(false);

        $this->assertStringContainsString('<a href="/reservation">Réserver</a>', $html);
        $this->assertStringNotContainsString('aria-disabled="true">Réserver', $html);
    }

    public function testGuestMenuOffersLoginWithoutStandaloneSignupLink(): void
    {
        foreach ([false, true] as $sharedLayout) {
            $html = $this->renderLayout(false, '', $sharedLayout);

            $this->assertStringContainsString('<a href="/connexion">Se connecter</a>', $html);
            $this->assertStringNotContainsString('<a href="/inscription">S\'inscrire</a>', $html);
        }
    }

    public function testManagerNavigationKeepsAdminLinks(): void
    {
        foreach ([false, true] as $sharedLayout) {
            $html = $this->renderLayout(true, 'gestionnaire', $sharedLayout);

            $this->assertStringContainsString('<a href="/reservation">Réserver</a>', $html);
            $this->assertStringContainsString('href="/admin/trajets"', $html);
            $this->assertStringContainsString('href="/admin/types"', $html);
            $this->assertStringContainsString('href="/admin/dashboard"', $html);
            $this->assertStringNotContainsString('/deconnexion', $html);
            $this->assertStringNotContainsString('class="logout-form"', $html);
        }
    }

    public function testLogoutIsAtTheEndOfProfilePageAndUsesLogoutCsrfToken(): void
    {
        $title = 'Test';
        $base_url = '/';
        $csp_nonce = 'test-nonce';
        $is_authenticated = true;
        $user_role = 'user';
        $email_verified = true;
        $logout_csrf_token = 'logout-token';
        $breadcrumbs = [];
        $profile = [
            'nom' => 'Utilisateur test',
            'email' => 'test@example.com',
            'telephone' => '0340000000',
        ];
        $is_admin = false;
        $role = 'user';
        $errors = [];
        $error = '';
        $success = '';
        $csrf_token = 'profile-token';

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/profil/index.php';
        $html = (string) ob_get_clean();

        $this->assertMatchesRegularExpression(
            '/<form class="profile-logout-form" method="post" action="\/deconnexion">.*?name="csrf_token" value="logout-token".*?<button class="btn btn--danger" type="submit">Déconnexion<\/button>.*?<\/form>/s',
            $html
        );
        $passwordLink = strpos($html, 'Changer mon mot de passe');
        $logoutForm = strpos($html, '<form class="profile-logout-form"');
        $this->assertNotFalse($passwordLink);
        $this->assertNotFalse($logoutForm);
        $this->assertGreaterThan($passwordLink, $logoutForm);
    }

    public function testRegularUserDoesNotSeeAdminLinksOrHeaderLogout(): void
    {
        $html = $this->renderLayout(true, 'user');

        $this->assertStringNotContainsString('href="/admin/trajets"', $html);
        $this->assertStringContainsString('href="/profil"', $html);
        $this->assertStringNotContainsString('/deconnexion', $html);
    }

    private function renderLayout(bool $isAuthenticated, string $role = '', bool $sharedLayout = false): string
    {
        $title = 'Test';
        $base_url = '/';
        $csp_nonce = 'test-nonce';
        $is_authenticated = $isAuthenticated;
        $user_role = $role;
        $logout_csrf_token = 'logout-token';
        $body_class = '';
        $extra_head = '';
        $content = '<p>contenu</p>';

        ob_start();
        $layoutPath = dirname(__DIR__, 2) . '/app/views/'
            . ($sharedLayout ? 'Shared/Views/layout.php' : 'layout.php');
        require $layoutPath;

        return (string) ob_get_clean();
    }
}
