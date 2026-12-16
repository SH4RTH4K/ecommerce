<?php

namespace Tests\Feature;

use App\Services\AdminDashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardWorkflowTest extends TestCase
{
    private function superAdminSession(): array
    {
        $admin = DB::table('tbl_admin')->where('is_active', 1)->orderBy('admin_id')->first();
        $this->assertNotNull($admin, 'An active administrator is required.');

        $all = ['dashboard', 'catalog', 'inventory', 'orders', 'customers', 'marketing', 'reports', 'settings', 'staff'];
        if ($admin->role_id) {
            DB::table('admin_roles')
                ->where('id', $admin->role_id)
                ->update(['permissions' => json_encode($all), 'updated_at' => now()]);
        }

        return [
            'admin_id' => $admin->admin_id,
            'admin_name' => $admin->admin_name,
            'admin_permissions' => $all,
        ];
    }

    private function createProductFixture(string $suffix, int $stockQuantity, string $condition): int
    {
        return DB::table('product')->insertGetId([
            'product_id' => 'DB-'.$suffix,
            'category_id' => '1',
            'sub_category' => '1',
            'manufacturer_id' => '1',
            'product_model' => 'Model-'.$suffix,
            'product_name' => 'Dashboard Fixture '.$suffix,
            'Product_description' => '<p>Fixture</p>',
            'offer_price' => 2500,
            'product_condition' => $condition,
            'product_image' => 'public/product_image/default.png',
            'publication_status' => 1,
            'top_product' => 0,
            'stock_tracking' => 1,
            'stock_quantity' => $stockQuantity,
            'sku' => 'SKU-'.$suffix,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_dashboard_surfaces_live_kpis_low_stock_queues_and_refund_aware_profit(): void
    {
        DB::beginTransaction();
        try {
            $suffix = str_random(6);
            $session = $this->superAdminSession();

            $lowId = $this->createProductFixture('LOW-'.$suffix, 2, 'In Stock');
            $outId = $this->createProductFixture('OUT-'.$suffix, 0, 'Out Of Stock');

            $orderId = DB::table('orders')->insertGetId([
                'order_number' => 'ORD-DB-'.$suffix,
                'customer_name' => 'Dashboard Buyer '.$suffix,
                'phone' => '01700000000',
                'email' => 'buyer-'.strtolower($suffix).'@example.com',
                'address' => 'Dhaka',
                'subtotal' => 5000,
                'discount' => 200,
                'delivery_charge' => 100,
                'total' => 4900,
                'payment_method' => 'cash_on_delivery',
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('order_items')->insert([
                'order_id' => $orderId,
                'product_id' => $lowId,
                'product_name' => 'Dashboard Fixture LOW-'.$suffix,
                'sku' => 'SKU-LOW-'.$suffix,
                'offer_price' => 2500,
                'unit_purchase_price' => 1600,
                'quantity' => 2,
                'subtotal' => 5000,
                'profit' => 1800,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('abandoned_carts')->insert([
                'recovery_token' => 'tok-'.$suffix,
                'email' => 'cart-'.strtolower($suffix).'@example.com',
                'items' => json_encode([]),
                'subtotal' => 3450,
                'status' => 'active',
                'last_activity_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $response = $this->withSession($session)->get('/dashboard?period=today');

            $response->assertStatus(200)
                ->assertSee('Net revenue (Today)')
                ->assertSee('Estimated net profit')
                ->assertSee('Net sales &amp; orders trend', false)
                ->assertSee('Storefront traffic')
                ->assertSee('Order pipeline')
                ->assertSee('Action queue')
                ->assertSee('Low &amp; out-of-stock products', false)
                ->assertSee('System health &amp; security', false)
                ->assertSee('Recent staff activity')
                ->assertSee('ORD-DB-'.$suffix)
                ->assertSee('Dashboard Fixture LOW-'.$suffix)
                ->assertSee('Dashboard Fixture OUT-'.$suffix)
                ->assertSee('/edit-product/'.$lowId)
                ->assertSee('/edit-product/'.$outId)
                ->assertSee('id="admin-menu-search"', false)
                ->assertDontSee('class="db-card orange"', false)
                ->assertDontSee('class="db-card green"', false)
                ->assertDontSee('class="db-card purple"', false)
                ->assertDontSee('class="db-card red"', false);
        } finally {
            DB::rollBack();
        }
    }

    public function test_dashboard_scopes_metrics_and_actions_by_admin_role_permissions(): void
    {
        DB::beginTransaction();
        try {
            $suffix = str_random(6);
            $roleId = DB::table('admin_roles')->insertGetId([
                'name' => 'Care Specialist '.$suffix,
                'permissions' => json_encode(['dashboard', 'customers']),
                'is_system' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $adminId = DB::table('tbl_admin')->insertGetId([
                'admin_name' => 'care_'.strtolower($suffix),
                'full_name' => 'Care Specialist',
                'admin_email' => 'care-'.strtolower($suffix).'@example.com',
                'role_id' => $roleId,
                'is_active' => 1,
                'admin_password' => Hash::make('SecretPass123!'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $response = $this->withSession([
                'admin_id' => $adminId,
                'admin_name' => 'care_'.strtolower($suffix),
            ])->get('/dashboard');

            $response->assertStatus(200)
                ->assertSee('Care Specialist '.$suffix)
                ->assertSee('Storefront traffic')
                ->assertSee('Customer care queue')
                ->assertSee('Popular storefront pages')
                ->assertDontSee('Estimated net profit')
                ->assertDontSee('Net revenue (')
                ->assertDontSee('Order pipeline')
                ->assertDontSee('Low &amp; out-of-stock products', false)
                ->assertDontSee('System health &amp; security', false)
                ->assertDontSee('Recent staff activity');

            $service = new AdminDashboardService();
            $payload = $service->build(Request::create('/dashboard', 'GET'), ['dashboard', 'customers']);

            $this->assertFalse($payload['capabilities']['reports']);
            $this->assertFalse($payload['capabilities']['settings']);
            $this->assertSame(0.0, (float) $payload['stats']['period_net_after_refunds']);
            $this->assertSame(0.0, (float) $payload['stats']['period_profit_after_refunds']);
            $this->assertNull($payload['systemHealth']);
            $this->assertTrue($payload['salesTrend']->isEmpty());
            $this->assertSame(['Customer inbox'], array_column($payload['quickActions'], 'label'));
        } finally {
            DB::rollBack();
        }
    }

    public function test_sitemap_and_robots_are_excluded_from_tracking_and_popular_pages(): void
    {
        DB::beginTransaction();
        try {
            $suffix = str_random(6);
            $session = $this->superAdminSession();

            $visitorId = DB::table('visitor_sessions')->insertGetId([
                'visitor_key' => 'vkey-'.$suffix,
                'current_path' => '/product-details/clean-item-'.$suffix,
                'landing_path' => '/product-details/clean-item-'.$suffix,
                'pageviews' => 2,
                'first_seen_at' => now(),
                'last_seen_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('page_visits')->insert([
                [
                    'visitor_session_id' => $visitorId,
                    'path' => '/sitemap.xml',
                    'visited_at' => now(),
                ],
                [
                    'visitor_session_id' => $visitorId,
                    'path' => '/robots.txt',
                    'visited_at' => now(),
                ],
                [
                    'visitor_session_id' => $visitorId,
                    'path' => '/product-details/clean-item-'.$suffix,
                    'visited_at' => now(),
                ],
            ]);

            $beforeSitemapCount = DB::table('page_visits')->where('path', '/sitemap.xml')->count();
            $this->get('/sitemap.xml');
            $afterSitemapCount = DB::table('page_visits')->where('path', '/sitemap.xml')->count();
            $this->assertSame($beforeSitemapCount, $afterSitemapCount);

            $response = $this->withSession($session)->get('/dashboard');
            $response->assertStatus(200)
                ->assertSee('/product-details/clean-item-'.$suffix)
                ->assertDontSee('/sitemap.xml')
                ->assertDontSee('/robots.txt');
        } finally {
            DB::rollBack();
        }
    }
}
