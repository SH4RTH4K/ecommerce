<?php

namespace Tests\Feature;

use App\Services\CartRecoveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CartRecoveryWorkflowTest extends TestCase
{
    private function marketingSession(array $permissions = ['dashboard', 'catalog', 'orders', 'marketing']): array
    {
        $admin = DB::table('tbl_admin')->where('is_active', 1)->orderBy('admin_id')->first();
        $this->assertNotNull($admin, 'An active administrator is required.');

        if ($admin->role_id) {
            DB::table('admin_roles')
                ->where('id', $admin->role_id)
                ->update(['permissions' => json_encode($permissions), 'updated_at' => now()]);
        }

        return [
            'admin_id' => $admin->admin_id,
            'admin_name' => $admin->admin_name,
            'admin_permissions' => $permissions,
        ];
    }

    private function createProduct(string $suffix, float $price = 4200.0, string $condition = 'In Stock', int $stockQty = 10): int
    {
        return DB::table('product')->insertGetId([
            'product_id' => 'AC-'.$suffix,
            'category_id' => '1',
            'sub_category' => '1',
            'manufacturer_id' => '1',
            'product_model' => 'AC-Model-'.$suffix,
            'product_name' => 'Recovery Product '.$suffix,
            'Product_description' => '<p>Test</p>',
            'offer_price' => $price,
            'product_condition' => $condition,
            'product_image' => 'public/product_image/default.png',
            'publication_status' => 1,
            'top_product' => 0,
            'stock_tracking' => 1,
            'stock_quantity' => $stockQty,
            'sku' => 'AC-SKU-'.$suffix,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_cart_clearing_checkout_email_capture_and_conversion_isolation(): void
    {
        DB::beginTransaction();
        try {
            $suffix = str_random(6);
            $productId = $this->createProduct('LIFE-'.$suffix);

            // 1. Add item -> captures active abandoned cart in DB
            $this->post('/cart/add/'.$productId, ['quantity' => 2])->assertRedirect();
            $cartId = session('abandoned_cart_id');
            $this->assertNotNull($cartId);
            $this->assertSame('active', DB::table('abandoned_carts')->where('id', $cartId)->value('status'));

            // 2. Removing the last item marks cart 'cleared' (NOT 'converted') and resets session key
            $this->post('/cart/remove/'.$productId)->assertRedirect();
            $this->assertSame('cleared', DB::table('abandoned_carts')->where('id', $cartId)->value('status'));
            $this->assertNull(session('abandoned_cart_id'));

            // 3. Re-add creates a NEW row, and a failed guest POST /checkout still captures email
            $this->post('/cart/add/'.$productId, ['quantity' => 1])->assertRedirect();
            $secondCartId = session('abandoned_cart_id');
            $this->assertNotSame($cartId, $secondCartId);

            $guestEmail = 'guest-'.strtolower($suffix).'@example.com';
            $this->post('/checkout', ['email' => $guestEmail])->assertRedirect();
            $this->assertSame($guestEmail, DB::table('abandoned_carts')->where('id', $secondCartId)->value('email'));

            // 4. Mark converted sets order/status/converted_at and leaves original row intact on later shopping
            $service = app(CartRecoveryService::class);
            $request = Request::create('/checkout', 'POST');
            $request->setLaravelSession(app('session.store'));
            $request->session()->put('abandoned_cart_id', $secondCartId);
            $service->markConverted($request, 99999);

            $convertedRow = DB::table('abandoned_carts')->where('id', $secondCartId)->first();
            $this->assertSame('converted', $convertedRow->status);
            $this->assertSame(99999, (int) $convertedRow->order_id);
            $this->assertNotNull($convertedRow->converted_at);
            $this->assertNull($request->session()->get('abandoned_cart_id'));
        } finally {
            DB::rollBack();
        }
    }

    public function test_recovery_link_is_idempotent_skips_out_of_stock_and_recovered_filter_shows_converted(): void
    {
        DB::beginTransaction();
        try {
            $suffix = str_random(6);
            $session = $this->marketingSession();
            $inStockId = $this->createProduct('IN-'.$suffix, 2500.0, 'In Stock', 5);
            $outStockId = $this->createProduct('OUT-'.$suffix, 1800.0, 'Out Of Stock', 0);

            $recoverableToken = bin2hex(random_bytes(16));
            $recoverableId = DB::table('abandoned_carts')->insertGetId([
                'recovery_token' => $recoverableToken,
                'email' => 'restore-'.strtolower($suffix).'@example.com',
                'items' => json_encode([$inStockId => 2, $outStockId => 1]),
                'subtotal' => 6800,
                'status' => 'active',
                'last_activity_at' => now()->subMinutes(45),
                'email_status' => 'pending',
                'created_at' => now()->subMinutes(50),
                'updated_at' => now()->subMinutes(45),
            ]);

            $convertedToken = bin2hex(random_bytes(16));
            $convertedId = DB::table('abandoned_carts')->insertGetId([
                'recovery_token' => $convertedToken,
                'email' => 'converted-'.strtolower($suffix).'@example.com',
                'items' => json_encode([$inStockId => 1]),
                'subtotal' => 2500,
                'status' => 'converted',
                'last_activity_at' => now()->subHours(2),
                'converted_at' => now()->subHour(),
                'email_status' => 'sent',
                'created_at' => now()->subHours(2),
                'updated_at' => now()->subHour(),
            ]);

            // First restore skips Out Of Stock item cleanly with warning flash and sets 'recovered'
            $this->get('/recover-cart/'.$recoverableToken)
                ->assertRedirect('/cart')
                ->assertSessionHas('success')
                ->assertSessionHas('warning');
            $this->assertSame('recovered', DB::table('abandoned_carts')->where('id', $recoverableId)->value('status'));
            $this->assertSame([$inStockId => 2], session('cart'));

            // Second visit remains idempotent (does NOT 404)
            $this->get('/recover-cart/'.$recoverableToken)->assertRedirect('/cart');

            // Converted cart link is no longer restorable
            $this->get('/recover-cart/'.$convertedToken)->assertStatus(404);

            // Admin ?status=recovered includes BOTH 'recovered' and 'converted' rows + decoded item titles
            $this->withSession($session)
                ->get('/abandoned-carts?status=recovered')
                ->assertStatus(200)
                ->assertSee('Cart #'.$recoverableId)
                ->assertSee('Cart #'.$convertedId)
                ->assertSee('Recovery Product IN-'.$suffix);
        } finally {
            DB::rollBack();
        }
    }

    public function test_reminder_retry_bulk_cli_command_and_marketing_rbac(): void
    {
        DB::beginTransaction();
        try {
            $suffix = str_random(6);
            $session = $this->marketingSession();
            $productId = $this->createProduct('REM-'.$suffix, 1500.0, 'In Stock', 5);

            $idleCartId = DB::table('abandoned_carts')->insertGetId([
                'recovery_token' => bin2hex(random_bytes(16)),
                'email' => 'idle-'.strtolower($suffix).'@example.com',
                'items' => json_encode([$productId => 1]),
                'subtotal' => 1500,
                'status' => 'active',
                'last_activity_at' => now()->subMinutes(60),
                'email_status' => 'pending',
                'reminder_count' => 0,
                'created_at' => now()->subMinutes(65),
                'updated_at' => now()->subMinutes(60),
            ]);

            $freshCartId = DB::table('abandoned_carts')->insertGetId([
                'recovery_token' => bin2hex(random_bytes(16)),
                'email' => 'fresh-'.strtolower($suffix).'@example.com',
                'items' => json_encode([$productId => 1]),
                'subtotal' => 1500,
                'status' => 'active',
                'last_activity_at' => now()->subMinutes(5),
                'email_status' => 'pending',
                'reminder_count' => 0,
                'created_at' => now()->subMinutes(5),
                'updated_at' => now()->subMinutes(5),
            ]);

            // CLI dry-run + execution processes idle cart only (>= 30m), leaving 5m-old cart untouched
            Artisan::call('cart:send-reminders', ['--dry-run' => true]);
            $this->assertSame('active', DB::table('abandoned_carts')->where('id', $idleCartId)->value('status'));

            Artisan::call('cart:send-reminders');
            $idleAfter = DB::table('abandoned_carts')->where('id', $idleCartId)->first();
            $this->assertSame('reminded', $idleAfter->status);
            $this->assertSame(1, (int) $idleAfter->reminder_count);
            $this->assertSame('active', DB::table('abandoned_carts')->where('id', $freshCartId)->value('status'));

            // Retry reminder increments reminder_count
            $this->withSession($session)
                ->from('/abandoned-carts?status=reminded')
                ->post('/abandoned-carts/'.$idleCartId.'/remind', ['retry' => '1'])
                ->assertRedirect('/abandoned-carts?status=reminded')
                ->assertSessionHas('message');
            $this->assertSame(2, (int) DB::table('abandoned_carts')->where('id', $idleCartId)->value('reminder_count'));

            // ?status=ready lists idle >= 30m email carts only
            $this->withSession($session)
                ->get('/abandoned-carts?status=ready')
                ->assertStatus(200)
                ->assertDontSee('fresh-'.strtolower($suffix).'@example.com');

            // RBAC: non-marketing role receives 403 across all cart recovery admin routes
            $noMarketing = $this->marketingSession(['dashboard', 'orders']);
            $this->withSession($noMarketing)->get('/abandoned-carts')->assertStatus(403);
            $this->withSession($noMarketing)->get('/abandoned-carts/'.$idleCartId)->assertStatus(403);
            $this->withSession($noMarketing)->post('/abandoned-carts/remind-eligible')->assertStatus(403);
            $this->withSession($noMarketing)->post('/abandoned-carts/'.$idleCartId.'/email', ['email' => 'x@example.com'])->assertStatus(403);
            $this->withSession($noMarketing)->post('/abandoned-carts/'.$idleCartId.'/remind')->assertStatus(403);
            $this->withSession($noMarketing)->post('/abandoned-carts/'.$idleCartId.'/delete')->assertStatus(403);
        } finally {
            DB::rollBack();
        }
    }

    public function test_cart_details_page_shows_regular_price_products_customer_history_and_attaches_email(): void
    {
        DB::beginTransaction();
        try {
            $suffix = str_random(6);
            $session = $this->marketingSession();

            // Regular-price-only product (offer_price = null) must never render ৳0
            $regularProductId = DB::table('product')->insertGetId([
                'product_id' => 'REG-'.$suffix,
                'category_id' => '1',
                'sub_category' => '1',
                'manufacturer_id' => '1',
                'product_model' => 'REG-MOD-'.$suffix,
                'product_name' => 'Regular Price Switch '.$suffix,
                'Product_description' => '<p>Regular price test</p>',
                'regular_price' => 5400,
                'offer_price' => null,
                'product_condition' => 'In Stock',
                'product_image' => 'public/product_image/default.png',
                'publication_status' => 1,
                'top_product' => 0,
                'stock_tracking' => 1,
                'stock_quantity' => 7,
                'sku' => 'SKU-REG-'.$suffix,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $guestCartId = DB::table('abandoned_carts')->insertGetId([
                'recovery_token' => bin2hex(random_bytes(16)),
                'email' => null,
                'items' => json_encode([$regularProductId => 2]),
                'subtotal' => 10800,
                'status' => 'active',
                'last_activity_at' => now()->subMinutes(40),
                'email_status' => 'pending',
                'reminder_count' => 0,
                'created_at' => now()->subMinutes(45),
                'updated_at' => now()->subMinutes(40),
            ]);

            // Queue page links to Details and renders regular price ৳5,400 cleanly (never ৳0)
            $this->withSession($session)
                ->get('/abandoned-carts?status=active')
                ->assertStatus(200)
                ->assertSee('/abandoned-carts/'.$guestCartId)
                ->assertSee('Details')
                ->assertSee('Regular Price Switch '.$suffix)
                ->assertSee('5,400');

            // Details page shows SKU, model, code, stock, and 404s cleanly on nonexistent ID
            $this->withSession($session)
                ->get('/abandoned-carts/'.$guestCartId)
                ->assertStatus(200)
                ->assertSee('Abandoned Cart #'.$guestCartId)
                ->assertSee('Regular Price Switch '.$suffix)
                ->assertSee('REG-'.$suffix)
                ->assertSee('REG-MOD-'.$suffix)
                ->assertSee('SKU-REG-'.$suffix)
                ->assertSee('7 in stock')
                ->assertSee('10,800')
                ->assertSee('Attach customer recovery email');

            $this->withSession($session)->get('/abandoned-carts/99999999')->assertStatus(404);

            // Attaching email with send_now saves email + marks reminded
            $attachedEmail = 'phone-lead-'.strtolower($suffix).'@example.com';
            $this->withSession($session)
                ->from('/abandoned-carts/'.$guestCartId)
                ->post('/abandoned-carts/'.$guestCartId.'/email', [
                    'email' => $attachedEmail,
                    'send_now' => '1',
                ])
                ->assertRedirect('/abandoned-carts/'.$guestCartId)
                ->assertSessionHas('message');

            $updated = DB::table('abandoned_carts')->where('id', $guestCartId)->first();
            $this->assertSame($attachedEmail, $updated->email);
            $this->assertSame('reminded', $updated->status);
            $this->assertSame(1, (int) $updated->reminder_count);

            // Delete from Details redirects cleanly back to list (no post-delete 404)
            $this->withSession($session)
                ->from('/abandoned-carts/'.$guestCartId)
                ->post('/abandoned-carts/'.$guestCartId.'/delete', ['return_to' => 'list'])
                ->assertRedirect('/abandoned-carts');
            $this->assertNull(DB::table('abandoned_carts')->where('id', $guestCartId)->first());
        } finally {
            DB::rollBack();
        }
    }
}
