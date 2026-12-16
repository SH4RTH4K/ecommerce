<?php

namespace Tests\Unit;

use App\Console\Kernel;
use App\Services\CartRecoveryService;
use Tests\TestCase;

class CartRecoveryServiceTest extends TestCase
{
    public function test_cart_recovery_constants_and_command_schedule_contract(): void
    {
        $this->assertSame(30, CartRecoveryService::DEFAULT_IDLE_MINUTES);
        $this->assertSame(
            ['all', 'active', 'ready', 'reminded', 'recovered', 'converted', 'cleared'],
            CartRecoveryService::FILTER_STATUSES
        );

        $kernelCode = file_get_contents(app_path('Console/Kernel.php'));
        $commandCode = file_get_contents(app_path('Console/Commands/SendAbandonedCartReminders.php'));

        $this->assertIsString($kernelCode);
        $this->assertStringContainsString("cart:send-reminders", $kernelCode);
        $this->assertIsString($commandCode);
        $this->assertStringContainsString('--dry-run', $commandCode);
    }

    public function test_abandoned_carts_view_and_css_satisfy_accessibility_and_responsive_contracts(): void
    {
        $view = file_get_contents(resource_path('views/admin/admin-pages/abandoned-carts.blade.php'));
        $detailView = file_get_contents(resource_path('views/admin/admin-pages/abandoned-cart-details.blade.php'));
        $css = file_get_contents(public_path('asset/expert-admin/css/admin-abandoned-carts.css'));

        $this->assertIsString($view);
        $this->assertStringContainsString('<main id="content"', $view);
        $this->assertStringContainsString('<h1>Cart Recovery &amp; Abandoned Carts</h1>', $view);
        $this->assertStringContainsString('admin-abandoned-carts.css', $view);
        $this->assertStringContainsString('<label for="ac-filter-q">', $view);
        $this->assertStringContainsString('<label for="ac-filter-email">', $view);
        $this->assertStringContainsString('aria-label="Copy link for cart #', $view);
        $this->assertStringContainsString('aria-label="Details for cart #', $view);
        $this->assertStringContainsString('aria-label="Delete saved cart #', $view);
        $this->assertStringContainsString('aria-hidden="true"', $view);

        $this->assertIsString($detailView);
        $this->assertStringContainsString('<main id="content"', $detailView);
        $this->assertStringContainsString('<h1>Abandoned Cart #{{ $cart->id }}</h1>', $detailView);
        $this->assertStringContainsString('for="ac-detail-email"', $detailView);
        $this->assertStringContainsString('aria-label="Copy link for cart #', $detailView);

        $this->assertIsString($css);
        $this->assertStringContainsString('min-height: 44px;', $css);
        $this->assertStringContainsString('grid-template-columns: repeat(4, minmax(0, 1fr))', $css);
        $this->assertStringContainsString('.ac-detail-grid', $css);
    }
}
