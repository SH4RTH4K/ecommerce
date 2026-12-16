<?php

namespace Tests\Unit;

use App\Services\CustomerInboxService;
use Illuminate\Http\Request;
use Tests\TestCase;

class CustomerInboxServiceTest extends TestCase
{
    public function test_return_redirect_url_preserves_valid_filters_and_rejects_invalid_values(): void
    {
        $service = new CustomerInboxService();

        $validRequest = Request::create('/review/1/moderate', 'POST', [
            'return_query' => 'tab=reviews&status=pending&rating=5&q=router&page=2&unknown=dropme',
        ]);
        $this->assertSame(
            url('/customer-inbox?tab=reviews&status=pending&rating=5&q=router&page=2'),
            $service->returnRedirectUrl($validRequest)
        );

        $invalidRequest = Request::create('/review/1/moderate', 'POST', [
            'return_query' => 'tab=bogus&rating=9&page=1',
        ]);
        $this->assertSame(url('/customer-inbox'), $service->returnRedirectUrl($invalidRequest));

        $emptyRequest = Request::create('/review/1/moderate', 'POST');
        $this->assertSame(url('/customer-inbox'), $service->returnRedirectUrl($emptyRequest));
    }

    public function test_customer_inbox_view_and_shell_css_satisfy_accessibility_and_responsive_contracts(): void
    {
        $inboxView = file_get_contents(resource_path('views/admin/admin-pages/customer-inbox.blade.php'));
        $inboxCss = file_get_contents(public_path('asset/expert-admin/css/admin-customer-inbox.css'));
        $responsiveCss = file_get_contents(public_path('asset/expert-admin/css/ecommerce-admin-responsive.css'));
        $menuView = file_get_contents(resource_path('views/admin/components/main-menu.blade.php'));

        $this->assertIsString($inboxView);
        $this->assertStringContainsString('<main id="content"', $inboxView);
        $this->assertStringContainsString('<h1>Customer Inbox</h1>', $inboxView);
        $this->assertStringContainsString('admin-customer-inbox.css', $inboxView);
        $this->assertStringContainsString('session(\'exception\')', $inboxView);
        $this->assertStringContainsString('$errors->any()', $inboxView);
        $this->assertStringContainsString('<label for="ci-filter-q">', $inboxView);
        $this->assertStringContainsString('aria-hidden="true"', $inboxView);

        $this->assertIsString($inboxCss);
        $this->assertStringContainsString('min-height: 44px;', $inboxCss);

        $this->assertIsString($responsiveCss);
        $this->assertStringContainsString('#364b5c !important', $responsiveCss);
        $this->assertStringContainsString('clip:rect(0,0,0,0)', $responsiveCss);

        $this->assertIsString($menuView);
        $this->assertStringContainsString('navPanel.inert', $menuView);
    }
}
