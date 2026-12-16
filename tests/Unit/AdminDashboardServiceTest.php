<?php

namespace Tests\Unit;

use App\Services\AdminDashboardService;
use Carbon\Carbon;
use Tests\TestCase;

class AdminDashboardServiceTest extends TestCase
{
    public function test_resolve_period_supports_today_7d_30d_month_and_falls_back_to_7d(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 14, 30, 0));

        try {
            $service = new AdminDashboardService();

            $default = $service->resolvePeriod('invalid-period');
            $this->assertSame('7d', $default['key']);
            $this->assertSame('2026-12-10', $default['start']->toDateString());
            $this->assertSame('2026-12-16', $default['end']->toDateString());
            $this->assertSame('2026-12-03', $default['prev_start']->toDateString());
            $this->assertSame('2026-12-09', $default['prev_end']->toDateString());

            $today = $service->resolvePeriod('today');
            $this->assertSame('today', $today['key']);
            $this->assertSame('2026-12-16', $today['start']->toDateString());
            $this->assertSame('2026-12-15', $today['prev_start']->toDateString());
            $this->assertSame('2026-12-10', $today['trend_start']->toDateString());

            $thirty = $service->resolvePeriod('30d');
            $this->assertSame('30d', $thirty['key']);
            $this->assertSame('2026-11-17', $thirty['start']->toDateString());
            $this->assertSame('2026-12-16', $thirty['end']->toDateString());
            $this->assertSame(30, (int) $thirty['start']->copy()->startOfDay()->diffInDays($thirty['end']->copy()->startOfDay()) + 1);

            $month = $service->resolvePeriod('month');
            $this->assertSame('month', $month['key']);
            $this->assertSame('2026-12-01', $month['start']->toDateString());
            $this->assertSame('2026-11-01', $month['prev_start']->toDateString());
            $this->assertSame('2026-11-16', $month['prev_end']->toDateString());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_and_shell_views_prevent_legacy_css_bleed_and_shell_regressions(): void
    {
        $dashboardView = file_get_contents(resource_path('views/admin/admin-pages/admin-home.blade.php'));
        $menuView = file_get_contents(resource_path('views/admin/components/main-menu.blade.php'));
        $footerView = file_get_contents(resource_path('views/admin/components/footer.blade.php'));
        $responsiveCss = file_get_contents(public_path('asset/expert-admin/css/ecommerce-admin-responsive.css'));

        $this->assertIsString($dashboardView);
        $this->assertStringContainsString('admin-dashboard.css', $dashboardView);
        $this->assertDoesNotMatchRegularExpression('/class="[^"]*db-card\s+(orange|green|purple|red)\b/', $dashboardView);

        $this->assertIsString($menuView);
        $this->assertStringContainsString('id="admin-menu-search"', $menuView);

        $this->assertIsString($footerView);
        $this->assertStringNotContainsString('2018 Experttechbd', $footerView);

        $this->assertIsString($responsiveCss);
        $this->assertStringContainsString('.nav-collapse.in.collapse', $responsiveCss);
        $this->assertStringContainsString('--admin-topbar-h', $responsiveCss);
    }
}
