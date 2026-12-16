<?php

namespace Tests\Feature;

use App\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductEditWorkflowTest extends TestCase
{
    private function adminSession(array $extraPermissions = []): array
    {
        $admin = DB::table('tbl_admin')->where('is_active', 1)->orderBy('admin_id')->first();
        $this->assertNotNull($admin, 'An active administrator is required.');

        $role = DB::table('admin_roles')->where('id', $admin->role_id)->first();
        $currentPermissions = [];
        if ($role && ! empty($role->permissions)) {
            $decoded = json_decode($role->permissions, true);
            if (is_array($decoded)) {
                $currentPermissions = array_values(array_filter($decoded, static fn ($item) => is_string($item) && trim($item) !== ''));
            }
        }

        $permissions = array_values(array_unique(array_merge($currentPermissions, ['catalog'], $extraPermissions)));
        if ($role) {
            DB::table('admin_roles')
                ->where('id', $admin->role_id)
                ->update([
                    'permissions' => json_encode($permissions),
                    'updated_at' => now(),
                ]);
        }

        return [
            'admin_id' => $admin->admin_id,
            'admin_name' => $admin->admin_name,
            'admin_permissions' => $permissions,
        ];
    }

    private function createTaxonomyFixtures(string $suffix): array
    {
        $companyId = DB::table('companies')->insertGetId([
            'name' => 'Workflow Company '.$suffix,
            'company_code' => 'WC'.strtoupper($suffix),
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $categoryId = DB::table('category')->insertGetId([
            'category_name' => 'Workflow Category '.$suffix,
            'category_code' => 'CAT'.strtoupper($suffix),
            'slug' => 'workflow-cat-'.strtolower($suffix),
            'category_description' => 'Workflow category',
            'icon_class' => 'fa-cogs',
            'is_featured' => 0,
            'display_order' => 99,
            'publication_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $subcategoryId = DB::table('sub_category')->insertGetId([
            'category_id' => $categoryId,
            'sub_category_name' => 'Workflow Subcategory '.$suffix,
            'subcategory_code' => 'SUB'.strtoupper($suffix),
            'slug' => 'workflow-sub-'.strtolower($suffix),
            'publication_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $brandId = DB::table('manufacturer')->insertGetId([
            'company_id' => $companyId,
            'manufacturer_name' => 'Workflow Brand '.$suffix,
            'brand_code' => 'BRD'.strtoupper($suffix),
            'slug' => 'workflow-brand-'.strtolower($suffix),
            'publication_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $seriesId = DB::table('product_series')->insertGetId([
            'manufacturer_id' => $brandId,
            'name' => 'Workflow Series '.$suffix,
            'series_code' => 'SER'.strtoupper($suffix),
            'slug' => 'workflow-series-'.strtolower($suffix),
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $attributeId = DB::table('catalog_attributes')->insertGetId([
            'category_id' => $categoryId,
            'name' => 'Connectivity',
            'slug' => 'connectivity-'.strtolower($suffix),
            'input_type' => 'text',
            'options' => null,
            'is_filterable' => 1,
            'is_comparable' => 1,
            'display_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return compact('companyId', 'categoryId', 'subcategoryId', 'brandId', 'seriesId', 'attributeId');
    }

    public function testAddToEditToUpdateRoundTripPreservesFormattingVisibilityConditionAndOrder(): void
    {
        DB::beginTransaction();
        try {
            $suffix = str_random(6);
            $session = $this->adminSession(['override_product_code', 'regenerate_product_code']);
            $fixtures = $this->createTaxonomyFixtures($suffix);

            $specInput = "[General Information]\nImage Sensor: 1/2.9\" CMOS\nOthers: Flash: 128Mbit\n    DDR: 1Gbit\n    AP pairing\n\n[Warranty]\nWarranty: 01-year Warranty";
            $descriptionInput = '<h2>Camera Overview</h2><p>Supports <strong>2MP</strong> video and safe table:</p><table><tr><td>Resolution</td><td>1080p</td></tr></table>';

            $this->withSession($session)->post('/save-product', [
                'product_id' => 'WF-'.$suffix,
                'company_id' => $fixtures['companyId'],
                'category_id' => $fixtures['categoryId'],
                'sub_category_id' => $fixtures['subcategoryId'],
                'manufacturer_id' => $fixtures['brandId'],
                'product_series_id' => $fixtures['seriesId'],
                'product_model' => 'WF-Model-'.$suffix,
                'product_name' => 'Workflow Camera '.$suffix,
                'short_description' => 'Short workflow summary '.$suffix,
                'attributes' => [$fixtures['attributeId'] => 'PoE / Wi-Fi'],
                'key_features' => "Feature One\nFeature Two",
                'specifications' => $specInput,
                'product_description' => $descriptionInput,
                'regular_price' => 4500,
                'offer_price' => 4100,
                'purchase_price' => 3200,
                'top_product' => 1,
                'publication_status' => 0,
                'product_condition' => 'Out Of Stock',
                'stock_quantity' => 0,
                'industry_profile' => 'technology',
                'warranty' => '1 YEAR',
                'seo_title' => 'Workflow Camera SEO '.$suffix,
                'seo_description' => 'Workflow SEO description '.$suffix,
            ])->assertRedirect('/add-product')->assertSessionHas('message');

            $product = Product::where('product_model', 'WF-Model-'.$suffix)->first();
            $this->assertNotNull($product);
            $this->assertFalse((bool) $product->publication_status);
            $this->assertSame('Out Of Stock', $product->product_condition);

            // Unpublished product is hidden from storefront
            $this->get('/product-details/'.$product->id)->assertNotFound();

            // Open Edit page and verify parity, formatting, selection state, and mobile visibility
            $editResponse = $this->withSession($session)->get('/edit-product/'.$product->id);
            $editResponse->assertOk();
            $editHtml = $editResponse->getContent();

            $this->assertStringNotContainsString('control-group hidden-phone', $editHtml);
            $this->assertStringContainsString('Update &amp; Continue Editing', $editHtml);
            $this->assertStringContainsString('<option value="0" selected>Unpublished', $editHtml);
            $this->assertStringContainsString('<option value="Out Of Stock" selected>Stock Out', $editHtml);
            $this->assertStringNotContainsString("\n [Warranty]", $editHtml);

            // Verify canonical field order matches Add Product (Category -> Subcategory -> Brand -> Series)
            $catPos = strpos($editHtml, 'id="catId"');
            $subPos = strpos($editHtml, 'id="selectSubCategory"');
            $brandPos = strpos($editHtml, 'id="brand_id"');
            $seriesPos = strpos($editHtml, 'id="product_series_id"');
            $this->assertIsInt($catPos);
            $this->assertTrue($catPos < $subPos && $subPos < $brandPos && $brandPos < $seriesPos);

            // Verify multiline indented spec stays lossless in textarea
            $expectedFormattedSpecs = format_specifications_for_editor($product->specifications);
            $this->assertStringContainsString("Others: Flash: 128Mbit\n    DDR: 1Gbit\n    AP pairing", $expectedFormattedSpecs);
            $this->assertStringContainsString(e($expectedFormattedSpecs), $editHtml);

            // Prime caches so update invalidation can be verified
            Cache::put('mega-menu-tree', ['stale'], 60);
            Cache::put('storefront-navbar-tree', ['stale'], 60);
            Cache::put('xml-sitemap', '<stale/>', 60);

            // Submit Update & Continue Editing toggling visibility to Published while keeping Out Of Stock
            $this->withSession($session)->post('/update-product', [
                'id' => $product->id,
                'submit_action' => 'continue',
                'product_id' => $product->product_id,
                'company_id' => $fixtures['companyId'],
                'category_id' => $fixtures['categoryId'],
                'sub_category_id' => $fixtures['subcategoryId'],
                'manufacturer_id' => $fixtures['brandId'],
                'product_series_id' => $fixtures['seriesId'],
                'product_model' => 'WF-Model-'.$suffix,
                'product_name' => 'Workflow Camera Updated '.$suffix,
                'short_description' => 'Short workflow summary '.$suffix,
                'attributes' => [$fixtures['attributeId'] => 'PoE / Wi-Fi'],
                'key_features' => "Feature One\nFeature Two\nFeature Three",
                'specifications' => $expectedFormattedSpecs,
                'product_description' => $descriptionInput,
                'regular_price' => 4500,
                'offer_price' => 4100,
                'purchase_price' => 3200,
                'top_product' => 1,
                'publication_status' => 1,
                'product_condition' => 'Out Of Stock',
                'stock_quantity' => 0,
                'industry_profile' => 'technology',
                'warranty' => '1 YEAR',
                'seo_title' => 'Workflow Camera SEO '.$suffix,
                'seo_description' => 'Workflow SEO description '.$suffix,
            ])->assertRedirect('/edit-product/'.$product->id)->assertSessionHas('message');

            $this->assertNull(Cache::get('mega-menu-tree'));
            $this->assertNull(Cache::get('storefront-navbar-tree'));
            $this->assertNull(Cache::get('xml-sitemap'));

            $updated = Product::findOrFail($product->id);
            $this->assertTrue((bool) $updated->publication_status);
            $this->assertSame('Out Of Stock', $updated->product_condition);
            $this->assertSame("Flash: 128Mbit\nDDR: 1Gbit\nAP pairing", $updated->specifications['Network & Connectivity']['Others'] ?? $updated->specifications['General Information']['Others'] ?? null);
            $this->assertSame(['Feature One', 'Feature Two', 'Feature Three'], $updated->key_features);

            // Re-open Edit page -> View on Storefront button is now visible
            $this->withSession($session)
                ->get('/edit-product/'.$product->id)
                ->assertOk()
                ->assertSee('View on Storefront');

            // Storefront product details renders updated info & formatted specifications cleanly
            $this->get('/product-details/'.$product->id)
                ->assertOk()
                ->assertSee('Workflow Camera Updated '.$suffix)
                ->assertSee('Feature Three')
                ->assertSee('Flash: 128Mbit')
                ->assertSee('DDR: 1Gbit')
                ->assertSee('Out Of Stock');
        } finally {
            DB::rollBack();
        }
    }

    public function testEditValidationFailurePreservesSubmittedInputAndUncheckedCheckboxes(): void
    {
        DB::beginTransaction();
        try {
            $suffix = str_random(6);
            $session = $this->adminSession();
            $fixtures = $this->createTaxonomyFixtures($suffix);

            $productId = DB::table('product')->insertGetId([
                'product_id' => 'VAL-'.$suffix,
                'product_code' => 'VAL-'.$suffix,
                'sku' => 'VAL-'.$suffix,
                'barcode' => 'BC1-'.$suffix,
                'company_id' => $fixtures['companyId'],
                'category_id' => $fixtures['categoryId'],
                'sub_category' => $fixtures['subcategoryId'],
                'manufacturer_id' => $fixtures['brandId'],
                'product_series_id' => $fixtures['seriesId'],
                'industry_profile' => 'clothing',
                'product_model' => 'OrigModel',
                'product_name' => 'Original Product '.$suffix,
                'Product_description' => '<p>Original body</p>',
                'key_features' => json_encode(['Old feature']),
                'specifications' => json_encode(['General' => ['Color' => 'Red']]),
                'gallery_images' => json_encode([]),
                'regular_price' => 1000,
                'purchase_price' => 700,
                'product_condition' => 'In Stock',
                'stock_quantity' => 10,
                'publication_status' => 1,
                'top_product' => 1,
                'is_new_arrival' => 1,
                'product_image' => 'asset/front-end/img/home/pic 1.jpg',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('product_variants')->insert([
                'product_id' => $productId,
                'name' => 'Blue / L',
                'sku' => 'VAR-'.$suffix,
                'price_adjustment' => 0,
                'stock_quantity' => 5,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Conflicting product so barcode validation fails
            DB::table('product')->insert([
                'product_id' => 'OTHER-'.$suffix,
                'product_code' => 'OTHER-'.$suffix,
                'sku' => 'OTHER-'.$suffix,
                'barcode' => 'DUP-'.$suffix,
                'category_id' => $fixtures['categoryId'],
                'sub_category' => '',
                'manufacturer_id' => $fixtures['brandId'],
                'industry_profile' => 'general',
                'product_model' => 'OtherModel',
                'product_name' => 'Other Product',
                'Product_description' => '',
                'key_features' => '[]',
                'specifications' => '{}',
                'gallery_images' => '[]',
                'regular_price' => 500,
                'purchase_price' => 300,
                'product_condition' => 'In Stock',
                'stock_quantity' => 1,
                'publication_status' => 1,
                'top_product' => 0,
                'is_new_arrival' => 0,
                'product_image' => 'asset/front-end/img/home/pic 1.jpg',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $response = $this->withSession($session)
                ->from('/edit-product/'.$productId)
                ->followingRedirects()
                ->post('/update-product', [
                    'id' => $productId,
                    'product_id' => 'VAL-'.$suffix,
                    'barcode' => 'DUP-'.$suffix,
                    'company_id' => $fixtures['companyId'],
                    'category_id' => $fixtures['categoryId'],
                    'sub_category_id' => $fixtures['subcategoryId'],
                    'manufacturer_id' => $fixtures['brandId'],
                    'product_series_id' => $fixtures['seriesId'],
                    'product_model' => 'EditedModel',
                    'product_name' => 'Edited Draft Name '.$suffix,
                    'key_features' => 'Edited Draft Feature',
                    'specifications' => "[General]\nColor: Navy",
                    'product_description' => '<p>Edited Draft Description</p>',
                    'regular_price' => 1250,
                    'purchase_price' => 700,
                    'publication_status' => 0,
                    'product_condition' => 'Out Of Stock',
                    'stock_quantity' => 0,
                    'industry_profile' => 'clothing',
                    // top_product & variants[0][is_active] intentionally omitted (unchecked)
                    'variants' => [
                        ['name' => 'Blue / L', 'sku' => 'VAR-'.$suffix, 'price_adjustment' => 0, 'stock_quantity' => 5],
                    ],
                ]);

            $response->assertOk();
            $html = $response->getContent();
            $this->assertStringContainsString('Edited Draft Name '.$suffix, $html);
            $this->assertStringContainsString('Edited Draft Feature', $html);
            $this->assertStringContainsString('Color: Navy', $html);
            $this->assertStringContainsString('<option value="0" selected>Unpublished', $html);
            $this->assertStringContainsString('<option value="Out Of Stock" selected>Stock Out', $html);
            $this->assertDoesNotMatchRegularExpression('/id="top_product"[^>]*checked/', $html);
            $this->assertDoesNotMatchRegularExpression('/name="variants\[0\]\[is_active\]"[^>]*checked/', $html);
        } finally {
            DB::rollBack();
        }
    }

    public function testEditProductRecordsCodeChangeReasonCanRemovePrimaryImageAndManageProductUsesResponsiveWrapper(): void
    {
        DB::beginTransaction();
        try {
            $suffix = str_random(6);
            $session = $this->adminSession(['override_product_code', 'regenerate_product_code']);
            $fixtures = $this->createTaxonomyFixtures($suffix);

            $productId = DB::table('product')->insertGetId([
                'product_id' => 'OLD-'.$suffix,
                'product_code' => 'OLD-'.$suffix,
                'sku' => 'OLD-'.$suffix,
                'company_id' => $fixtures['companyId'],
                'category_id' => $fixtures['categoryId'],
                'sub_category' => $fixtures['subcategoryId'],
                'manufacturer_id' => $fixtures['brandId'],
                'product_series_id' => $fixtures['seriesId'],
                'industry_profile' => 'general',
                'product_model' => 'ImgModel',
                'product_name' => 'Image Reset Product '.$suffix,
                'Product_description' => '<p>Body</p>',
                'key_features' => '[]',
                'specifications' => '{}',
                'gallery_images' => '[]',
                'regular_price' => 900,
                'purchase_price' => 500,
                'product_condition' => 'In Stock',
                'stock_quantity' => 3,
                'publication_status' => 1,
                'top_product' => 0,
                'is_new_arrival' => 0,
                'product_image' => 'asset/front-end/img/Product_image/nonexistent-test-image.webp',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->withSession($session)
                ->get('/manage-product')
                ->assertOk()
                ->assertSee('admin-table-responsive')
                ->assertSee('/edit-product/'.$productId);

            $this->withSession($session)->post('/update-product', [
                'id' => $productId,
                'product_id' => 'OLD-'.$suffix,
                'product_code' => 'NEW-'.strtoupper($suffix),
                'product_code_reason' => 'Standardized SKU format',
                'company_id' => $fixtures['companyId'],
                'category_id' => $fixtures['categoryId'],
                'sub_category_id' => $fixtures['subcategoryId'],
                'manufacturer_id' => $fixtures['brandId'],
                'product_series_id' => $fixtures['seriesId'],
                'product_model' => 'ImgModel',
                'product_name' => 'Image Reset Product '.$suffix,
                'regular_price' => 900,
                'purchase_price' => 500,
                'publication_status' => 1,
                'product_condition' => 'In Stock',
                'stock_quantity' => 3,
                'industry_profile' => 'general',
                'remove_product_image' => 1,
            ])->assertRedirect('/manage-product')->assertSessionHas('message');

            $updated = DB::table('product')->where('id', $productId)->first();
            $this->assertSame('asset/front-end/img/home/pic 1.jpg', $updated->product_image);
            $this->assertSame('NEW-'.strtoupper($suffix), $updated->product_code);
            $this->assertDatabaseHas('product_code_histories', [
                'product_id' => $productId,
                'old_code' => 'OLD-'.$suffix,
                'new_code' => 'NEW-'.strtoupper($suffix),
                'reason' => 'Standardized SKU format',
            ]);
        } finally {
            DB::rollBack();
        }
    }
}
