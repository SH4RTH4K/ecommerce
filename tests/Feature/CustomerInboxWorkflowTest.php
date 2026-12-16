<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerInboxWorkflowTest extends TestCase
{
    private function customerAdminSession(array $permissions = ['dashboard', 'catalog', 'orders', 'customers']): array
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

    private function createProduct(string $suffix, bool $softDeleted = false): int
    {
        return DB::table('product')->insertGetId([
            'product_id' => 'CI-'.$suffix,
            'category_id' => '1',
            'sub_category' => '1',
            'manufacturer_id' => '1',
            'product_model' => 'CI-Model-'.$suffix,
            'product_name' => 'Inbox Test Product '.$suffix,
            'Product_description' => '<p>Test description</p>',
            'offer_price' => 3200,
            'product_condition' => 'In Stock',
            'product_image' => 'public/product_image/default.png',
            'publication_status' => 1,
            'top_product' => 0,
            'deleted_at' => $softDeleted ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_storefront_submissions_notify_admin_and_inbox_supports_tabs_filters_and_deleted_products(): void
    {
        DB::beginTransaction();
        try {
            $suffix = str_random(6);
            $session = $this->customerAdminSession();
            $liveProductId = $this->createProduct('LIVE-'.$suffix, false);
            $deletedProductId = $this->createProduct('DEL-'.$suffix, true);

            $userId = DB::table('users')->insertGetId([
                'name' => 'Inbox Customer '.$suffix,
                'email' => 'customer-'.strtolower($suffix).'@example.com',
                'password' => Hash::make('Password123!'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $customer = User::findOrFail($userId);

            $this->actingAs($customer)->post('/products/'.$liveProductId.'/reviews', [
                'customer_name' => 'Tariq '.$suffix,
                'email' => $customer->email,
                'rating' => 5,
                'review' => 'Excellent throughput and stable Wi-Fi coverage in our office.',
            ])->assertRedirect()->assertSessionHas('success');

            $this->actingAs($customer)->post('/products/'.$liveProductId.'/questions', [
                'customer_name' => 'Tariq '.$suffix,
                'email' => $customer->email,
                'question' => 'Does this model support ceiling mounting brackets '.$suffix.'?',
            ])->assertRedirect()->assertSessionHas('success');

            $this->actingAs($customer)->post('/support-request', [
                'customer_name' => 'Tariq '.$suffix,
                'email' => $customer->email,
                'phone' => '01711112222',
                'subject' => 'Invoice question '.$suffix,
                'order_number' => 'ORD-CI-'.$suffix,
                'message' => 'Please share a VAT invoice copy for my latest order.',
            ])->assertRedirect()->assertSessionHas('success');

            // Ensure review on a soft-deleted product remains visible rather than vanishing silently.
            DB::table('product_reviews')->insert([
                'product_id' => $deletedProductId,
                'customer_name' => 'Deleted Product Reviewer '.$suffix,
                'email' => 'deleted-'.strtolower($suffix).'@example.com',
                'rating' => 4,
                'review' => 'Good hardware even after catalog removal '.$suffix,
                'is_approved' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->assertGreaterThanOrEqual(
                3,
                DB::table('store_notifications')->where('recipient_type', 'admin')->where('title', 'like', '%'.$suffix.'%')->count()
                    + DB::table('store_notifications')->where('recipient_type', 'admin')->where('message', 'like', '%'.$suffix.'%')->count()
            );

            $this->withSession($session)->get('/customer-inbox')
                ->assertStatus(200)
                ->assertSee('Customer Inbox')
                ->assertSee('Invoice question '.$suffix)
                ->assertSee('Does this model support ceiling mounting brackets '.$suffix.'?')
                ->assertSee('Inbox Test Product DEL-'.$suffix.' (Unavailable)');

            $this->withSession($session)->get('/customer-inbox?tab=support&status=new&q='.urlencode($suffix))
                ->assertStatus(200)
                ->assertSee('Invoice question '.$suffix)
                ->assertSee('/manage-orders?search=ORD-CI-'.$suffix)
                ->assertDontSee('Excellent throughput and stable Wi-Fi coverage');

            $this->withSession($session)->get('/customer-inbox?tab=reviews&rating=5&q='.urlencode($suffix))
                ->assertStatus(200)
                ->assertSee('Excellent throughput and stable Wi-Fi coverage')
                ->assertDontSee('Good hardware even after catalog removal '.$suffix);
        } finally {
            DB::rollBack();
        }
    }

    public function test_review_question_and_support_actions_persist_notify_customers_and_preserve_filters(): void
    {
        DB::beginTransaction();
        try {
            $suffix = str_random(6);
            $session = $this->customerAdminSession();
            $productId = $this->createProduct('ACT-'.$suffix);

            $userId = DB::table('users')->insertGetId([
                'name' => 'Reply Customer '.$suffix,
                'email' => 'reply-'.strtolower($suffix).'@example.com',
                'password' => Hash::make('Password123!'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $reviewId = DB::table('product_reviews')->insertGetId([
                'product_id' => $productId,
                'user_id' => $userId,
                'customer_name' => 'Reviewer '.$suffix,
                'email' => 'reply-'.strtolower($suffix).'@example.com',
                'rating' => 5,
                'review' => 'Solid performance '.$suffix,
                'is_approved' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $questionId = DB::table('product_questions')->insertGetId([
                'product_id' => $productId,
                'user_id' => $userId,
                'customer_name' => 'Asker '.$suffix,
                'email' => 'reply-'.strtolower($suffix).'@example.com',
                'question' => 'Is PSU included '.$suffix.'?',
                'is_approved' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $ticketId = DB::table('support_requests')->insertGetId([
                'user_id' => $userId,
                'customer_name' => 'Ticket Owner '.$suffix,
                'email' => 'reply-'.strtolower($suffix).'@example.com',
                'phone' => '01800000000',
                'subject' => 'Warranty check '.$suffix,
                'order_number' => 'ORD-ACT-'.$suffix,
                'message' => 'Need serial verification '.$suffix,
                'status' => 'new',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Review approve -> hide -> delete preserving tab & status filter
            $this->withSession($session)->post('/review/'.$reviewId.'/moderate', [
                'action' => 'approve',
                'return_query' => 'tab=reviews&status=pending',
            ])->assertRedirect('/customer-inbox?tab=reviews&status=pending');
            $this->assertSame(1, (int) DB::table('product_reviews')->where('id', $reviewId)->value('is_approved'));

            $this->withSession($session)->post('/review/'.$reviewId.'/moderate', [
                'action' => 'hide',
            ])->assertRedirect('/customer-inbox');
            $this->assertSame(0, (int) DB::table('product_reviews')->where('id', $reviewId)->value('is_approved'));

            // Blank Q&A answer redirects back with validation errors
            $this->withSession($session)
                ->from('/customer-inbox?tab=questions')
                ->post('/question/'.$questionId.'/answer', [
                    'action' => 'answer',
                    'item_ref' => 'question-'.$questionId,
                    'answer' => '',
                ])->assertRedirect('/customer-inbox?tab=questions')->assertSessionHasErrors('answer');

            // Valid Q&A answer publishes + creates customer notification, then supports hide & republish
            $this->withSession($session)->post('/question/'.$questionId.'/answer', [
                'action' => 'answer',
                'return_query' => 'tab=questions',
                'answer' => 'Yes, a 12V adapter is included inside the retail box.',
            ])->assertRedirect('/customer-inbox?tab=questions');

            $qRow = DB::table('product_questions')->where('id', $questionId)->first();
            $this->assertSame(1, (int) $qRow->is_approved);
            $this->assertNotNull($qRow->answered_at);
            $this->assertSame(1, DB::table('store_notifications')->where('recipient_type', 'customer')->where('user_id', $userId)->where('action_url', url('/product-details/'.$productId))->count());

            $this->withSession($session)->post('/question/'.$questionId.'/answer', ['action' => 'hide'])->assertRedirect('/customer-inbox');
            $this->assertSame(0, (int) DB::table('product_questions')->where('id', $questionId)->value('is_approved'));
            $this->withSession($session)->post('/question/'.$questionId.'/answer', ['action' => 'publish'])->assertRedirect('/customer-inbox');
            $this->assertSame(1, (int) DB::table('product_questions')->where('id', $questionId)->value('is_approved'));

            // Support request customer_reply + internal note + status + customer notification
            $this->withSession($session)->post('/support/'.$ticketId.'/update', [
                'action' => 'update',
                'return_query' => 'tab=support',
                'status' => 'resolved',
                'customer_reply' => 'Your serial number is covered until December 2027.',
                'notify_customer' => '1',
                'admin_note' => 'Checked warranty batch spreadsheet.',
            ])->assertRedirect('/customer-inbox?tab=support');

            $tRow = DB::table('support_requests')->where('id', $ticketId)->first();
            $this->assertSame('resolved', $tRow->status);
            $this->assertSame('Your serial number is covered until December 2027.', $tRow->customer_reply);
            $this->assertSame('Checked warranty batch spreadsheet.', $tRow->admin_note);
            $this->assertNotNull($tRow->replied_at);
            $this->assertSame(1, DB::table('store_notifications')->where('recipient_type', 'customer')->where('user_id', $userId)->where('title', 'Support update: Warranty check '.$suffix)->count());

            // Support closed/spam transition + delete cleanup
            $this->withSession($session)->post('/support/'.$ticketId.'/update', [
                'action' => 'update',
                'status' => 'closed',
            ])->assertRedirect('/customer-inbox');
            $this->assertSame('closed', DB::table('support_requests')->where('id', $ticketId)->value('status'));

            $this->withSession($session)->post('/support/'.$ticketId.'/update', ['action' => 'delete'])->assertRedirect('/customer-inbox');
            $this->assertNull(DB::table('support_requests')->where('id', $ticketId)->first());
        } finally {
            DB::rollBack();
        }
    }

    public function test_customer_inbox_routes_enforce_customers_permission(): void
    {
        DB::beginTransaction();
        try {
            $restrictedSession = $this->customerAdminSession(['dashboard', 'catalog']);
            $this->withSession($restrictedSession)->get('/customer-inbox')->assertStatus(403);
            $this->withSession($restrictedSession)->post('/review/1/moderate', ['action' => 'approve'])->assertStatus(403);
            $this->withSession($restrictedSession)->post('/question/1/answer', ['action' => 'answer', 'answer' => 'Ok'])->assertStatus(403);
            $this->withSession($restrictedSession)->post('/support/1/update', ['status' => 'resolved'])->assertStatus(403);

            $customersOnlySession = $this->customerAdminSession(['dashboard', 'customers']);
            $this->withSession($customersOnlySession)
                ->get('/customer-inbox')
                ->assertStatus(200)
                ->assertSee('Customer Inbox');
        } finally {
            DB::rollBack();
        }
    }
}
