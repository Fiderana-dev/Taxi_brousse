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

    public function testAuthenticatedNavigationKeepsAdminLinks(): void
    {
        $html = $this->renderLayout(true);

        $this->assertStringContainsString('<a href="/reservation">Réserver</a>', $html);
        $this->assertStringContainsString('href="/admin/trajets"', $html);
        $this->assertStringContainsString('href="/admin/types"', $html);
    }

    private function renderLayout(bool $isAuthenticated): string
    {
        $title = 'Test';
        $base_url = '/';
        $csp_nonce = 'test-nonce';
        $is_authenticated = $isAuthenticated;
        $body_class = '';
        $extra_head = '';
        $content = '<p>contenu</p>';

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/layout.php';

        return (string) ob_get_clean();
    }
}
