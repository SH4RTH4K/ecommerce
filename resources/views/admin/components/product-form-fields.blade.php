@php
    $isEdit = ($mode ?? 'add') === 'edit';
    $editingProduct = $isEdit && isset($product_info) ? $product_info : null;
    $hasOldInput = count(old()) > 0;
    $adminPermissions = (array) session('admin_permissions', []);
    $activeProductCodeConfig = $productCodeSnapshot ?? [];
    $productCodeAutoGenerate = (bool) ($activeProductCodeConfig['auto_generate'] ?? true);
    $canOverrideProductCode = in_array('override_product_code', $adminPermissions, true);
    $canRegenerateProductCode = in_array('regenerate_product_code', $adminPermissions, true);
    $existingProductCode = $editingProduct ? trim((string) ($editingProduct->product_code ?? $editingProduct->sku ?? '')) : '';
    $productCodeManualAllowed = $isEdit
        ? ($existingProductCode !== ''
            ? $canRegenerateProductCode
            : ($canOverrideProductCode && ((bool) ($activeProductCodeConfig['allow_manual_override'] ?? false) || ! $productCodeAutoGenerate)))
        : ($canOverrideProductCode && ((bool) ($activeProductCodeConfig['allow_manual_override'] ?? false) || ! $productCodeAutoGenerate));

    $selectedProductCode = old('product_code', old('sku', $existingProductCode));
    $selectedCompanyId = (string) old('company_id', $editingProduct->company_id ?? '');
    $selectedBranchId = (string) old('branch_id', $editingProduct->branch_id ?? '');
    $selectedCategoryId = (string) old('category_id', $editingProduct->category_id ?? (optional($category->first())->category_id ?? ''));
    $selectedSubCategoryId = (string) old('sub_category_id', $editingProduct->sub_category ?? '');
    $selectedBrandId = (string) old('manufacturer_id', $editingProduct->manufacturer_id ?? '');
    $selectedSeriesId = (string) old('product_series_id', $editingProduct->product_series_id ?? '');
    $selectedCondition = (string) old('product_condition', $editingProduct->product_condition ?? 'In Stock');
    $selectedVisibility = (string) old('publication_status', $editingProduct ? (string) ((int) $editingProduct->publication_status) : '0');
    $featuredChecked = $hasOldInput ? (bool) old('top_product') : (bool) ($editingProduct->top_product ?? false);
    $newArrivalChecked = $hasOldInput ? (bool) old('is_new_arrival') : (bool) ($editingProduct->is_new_arrival ?? false);
    $keyFeaturesValue = old('key_features', $editingProduct ? implode("\n", array_map('strval', (array) $editingProduct->key_features)) : '');
    $specificationsValue = old('specifications', $editingProduct ? format_specifications_for_editor($editingProduct->specifications) : '');
    $productDescriptionValue = old('product_description', $editingProduct ? ($editingProduct->product_description ?? $editingProduct->Product_description ?? '') : '');
    $removedGalleryOld = (array) old('remove_gallery_images', []);
    $existingPrimaryImage = $editingProduct ? trim((string) ($editingProduct->product_image ?? '')) : '';
    $hasCustomPrimaryImage = $existingPrimaryImage !== '' && $existingPrimaryImage !== 'asset/front-end/img/home/pic 1.jpg';
@endphp

<fieldset class="form-horizontal product-form-fieldset"
    data-product-form-mode="{{ $isEdit ? 'edit' : 'add' }}"
    data-preview-url="{{ url('/product-code-configuration/preview') }}"
    data-csrf-token="{{ csrf_token() }}">
    @if($isEdit && $editingProduct)
        <input type="hidden" name="id" value="{{ $editingProduct->id }}">
    @endif

    <div class="control-group {{ $errors->has('product_id') ? 'error' : '' }}">
        <label class="control-label" for="product_id">Product ID</label>
        <div class="controls">
            <input type="text" name="product_id" id="product_id" class="span6" value="{{ old('product_id', $editingProduct->product_id ?? '') }}" maxlength="255" placeholder="Auto-filled from Product Code when left blank">
            @if($errors->has('product_id'))<span class="help-inline">{{ $errors->first('product_id') }}</span>@endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('company_id') ? 'error' : '' }}">
        <label class="control-label" for="company_id">Company</label>
        <div class="controls">
            <select id="company_id" name="company_id" class="span6" data-rel="chosen" data-placeholder="Search companies...">
                <option value="">Auto-detect from brand</option>
                @foreach($companies as $company)
                    <option value="{{ $company->id }}" {{ $selectedCompanyId === (string) $company->id ? 'selected' : '' }}>{{ $company->name }}{{ $company->company_code ? ' · '.$company->company_code : '' }}</option>
                @endforeach
            </select>
            @if($errors->has('company_id'))
                <span class="help-inline">{{ $errors->first('company_id') }}</span>
            @else
                <p class="help-block">Optional. If left blank, the brand's company will be used when available.</p>
            @endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('branch_id') ? 'error' : '' }}">
        <label class="control-label" for="branch_id">Branch</label>
        <div class="controls">
            <select id="branch_id" name="branch_id" class="span6" data-rel="chosen" data-placeholder="Search branches...">
                <option value="">Global / not branch-specific</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" {{ $selectedBranchId === (string) $branch->id ? 'selected' : '' }}>{{ $branch->name }}{{ $branch->code ? ' · '.$branch->code : '' }}</option>
                @endforeach
            </select>
            @if($errors->has('branch_id'))<span class="help-inline">{{ $errors->first('branch_id') }}</span>@endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('product_code') ? 'error' : '' }}">
        <label class="control-label" for="product_code">Product Code</label>
        <div class="controls">
            <input type="text" name="product_code" id="product_code" value="{{ $selectedProductCode }}" class="span6" maxlength="100" placeholder="Auto-generated when blank" {{ $productCodeManualAllowed ? '' : 'readonly' }}>
            @if($errors->has('product_code'))
                <span class="help-inline">{{ $errors->first('product_code') }}</span>
            @else
                <p class="help-block">{{ $productCodeManualAllowed ? 'Manual override is allowed for your role.' : 'This code is generated automatically by the active configuration.' }}</p>
            @endif
        </div>
    </div>

    @if($isEdit && $productCodeManualAllowed)
        <div class="control-group {{ $errors->has('product_code_reason') ? 'error' : '' }}">
            <label class="control-label" for="product_code_reason">Code Change Reason</label>
            <div class="controls">
                <input type="text" name="product_code_reason" id="product_code_reason" value="{{ old('product_code_reason') }}" class="span6" maxlength="255" placeholder="Optional audit note when changing Product Code">
            </div>
        </div>
    @endif

    <div class="control-group">
        <label class="control-label" for="product-code-preview">Product Code Preview</label>
        <div class="controls">
            <div class="alert alert-info product-code-preview-box" style="margin-bottom:0">
                <strong id="product-code-preview">Select company, category, brand, and series to see the generated code.</strong>
                <div id="product-code-preview-meta" style="margin-top:4px">
                    Active configuration: {{ $activeProductCodeConfig['name'] ?? config('product_code.default_name', 'Default Product Code') }}
                    @if($isEdit && $existingProductCode !== '')
                        · Current saved code: <code>{{ $existingProductCode }}</code>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="control-group {{ $errors->has('barcode') ? 'error' : '' }}">
        <label class="control-label" for="barcode">Barcode</label>
        <div class="controls">
            <input type="text" name="barcode" id="barcode" value="{{ old('barcode', $editingProduct->barcode ?? '') }}" class="span6" maxlength="64" inputmode="numeric" autocomplete="off" placeholder="Scan or enter UPC, EAN, ISBN, etc.">
            @if($errors->has('barcode'))<span class="help-inline">{{ $errors->first('barcode') }}</span>@else<p class="help-block">Optional. Each barcode must be unique.</p>@endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('category_id') ? 'error' : '' }}">
        <label class="control-label" for="catId">Product Category</label>
        <div class="controls">
            <select id="catId" name="category_id" class="span6" data-rel="chosen" data-placeholder="Search categories...">
                @foreach($category as $vcategory)
                    <option value="{{ $vcategory->category_id }}" {{ $selectedCategoryId === (string) $vcategory->category_id ? 'selected' : '' }}>{{ $vcategory->category_name }}</option>
                @endforeach
            </select>
            @if($errors->has('category_id'))<span class="help-inline">{{ $errors->first('category_id') }}</span>@endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('sub_category_id') ? 'error' : '' }}">
        <label class="control-label" for="selectSubCategory">Sub Category</label>
        <div class="controls">
            <select id="selectSubCategory" name="sub_category_id" class="span6" data-rel="chosen" data-placeholder="Search sub-categories...">
                <option value="">None</option>
                @foreach($sub_category as $vcategory)
                    <option value="{{ $vcategory->sub_category_id }}" data-parent-category="{{ $vcategory->category_id }}" {{ $selectedSubCategoryId === (string) $vcategory->sub_category_id ? 'selected' : '' }}>{{ $vcategory->sub_category_name }}</option>
                @endforeach
            </select>
            @if($errors->has('sub_category_id'))<span class="help-inline">{{ $errors->first('sub_category_id') }}</span>@endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('manufacturer_id') ? 'error' : '' }}">
        <label class="control-label" for="brand_id">Brand</label>
        <div class="controls">
            <select id="brand_id" name="manufacturer_id" class="span6" data-rel="chosen" data-placeholder="Search brands...">
                <option value="">No brand / not applicable</option>
                @foreach($manufacturer as $vmanufacturer)
                    <option value="{{ $vmanufacturer->manufacturer_id }}" {{ $selectedBrandId === (string) $vmanufacturer->manufacturer_id ? 'selected' : '' }}>{{ $vmanufacturer->company_name ? $vmanufacturer->company_name.' → ' : '' }}{{ $vmanufacturer->manufacturer_name }}</option>
                @endforeach
            </select>
            @if($errors->has('manufacturer_id'))<span class="help-inline">{{ $errors->first('manufacturer_id') }}</span>@endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('product_series_id') ? 'error' : '' }}">
        <label class="control-label" for="product_series_id">Collection / Product Line</label>
        <div class="controls">
            <select id="product_series_id" name="product_series_id" class="span6" data-rel="chosen" data-placeholder="Search collections...">
                <option value="">None / not applicable</option>
                @foreach($productSeries as $series)
                    <option value="{{ $series->id }}" data-brand="{{ $series->manufacturer_id }}" {{ $selectedSeriesId === (string) $series->id ? 'selected' : '' }}>{{ $series->name }}</option>
                @endforeach
            </select>
            @if($errors->has('product_series_id'))
                <span class="help-inline">{{ $errors->first('product_series_id') }}</span>
            @else
                <p class="help-block">Optional. Examples: ThinkPad, Summer Collection, or Premium Range.</p>
            @endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('product_model') ? 'error' : '' }}">
        <label class="control-label" for="product_model">Product Model</label>
        <div class="controls">
            <input type="text" name="product_model" id="product_model" class="span6" value="{{ old('product_model', $editingProduct->product_model ?? '') }}">
            @if($errors->has('product_model'))<span class="help-inline">{{ $errors->first('product_model') }}</span>@endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('product_name') ? 'error' : '' }}">
        <label class="control-label" for="product_name">Product Name</label>
        <div class="controls">
            <input type="text" name="product_name" id="product_name" class="span6 product-wide-input" value="{{ old('product_name', $editingProduct->product_name ?? '') }}">
            @if($errors->has('product_name'))<span class="help-inline">{{ $errors->first('product_name') }}</span>@endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('short_description') ? 'error' : '' }}">
        <label class="control-label" for="short_description">Short Description</label>
        <div class="controls">
            <textarea name="short_description" id="short_description" class="span6 product-wide-input" rows="3" placeholder="Short summary shown on product cards">{{ old('short_description', $editingProduct->short_description ?? '') }}</textarea>
            @if($errors->has('short_description'))<span class="help-inline">{{ $errors->first('short_description') }}</span>@endif
        </div>
    </div>

    <div id="catalog-attribute-fields">
        @foreach($catalogAttributes as $categoryId => $attributes)
            <div class="catalog-attribute-group" data-category="{{ $categoryId }}" style="{{ $selectedCategoryId === (string) $categoryId ? 'display:block' : 'display:none' }}">
                <div class="control-group">
                    <div class="control-label"><strong>Category Attributes</strong></div>
                    <div class="controls"><p class="help-block" style="margin-top:5px">Used by storefront filters and product comparison.</p></div>
                </div>
                @foreach($attributes as $attribute)
                    @php
                        $options = (array) json_decode($attribute->options, true);
                        $savedValue = isset($productAttributeValues[$attribute->id]) ? $productAttributeValues[$attribute->id] : '';
                        $current = old('attributes.'.$attribute->id, $savedValue);
                        $currentMultiple = is_array($current) ? array_map('strval', $current) : array_map('strval', (array) json_decode((string) $current, true));
                    @endphp
                    <div class="control-group">
                        <label class="control-label" for="attribute-{{ $attribute->id }}">{{ $attribute->name }}</label>
                        <div class="controls">
                            @if($attribute->input_type === 'select')
                                <select id="attribute-{{ $attribute->id }}" name="attributes[{{ $attribute->id }}]" class="span6">
                                    <option value="">Not specified</option>
                                    @foreach($options as $option)
                                        <option value="{{ $option }}" {{ (string) $current === (string) $option ? 'selected' : '' }}>{{ $option }}</option>
                                    @endforeach
                                </select>
                            @elseif($attribute->input_type === 'multiselect')
                                <select id="attribute-{{ $attribute->id }}" name="attributes[{{ $attribute->id }}][]" multiple size="{{ min(6, max(3, count($options))) }}" class="span6">
                                    @foreach($options as $option)
                                        <option value="{{ $option }}" {{ in_array((string) $option, $currentMultiple, true) ? 'selected' : '' }}>{{ $option }}</option>
                                    @endforeach
                                </select>
                                <p class="help-block">Hold Ctrl to choose multiple values.</p>
                            @else
                                <input type="text" id="attribute-{{ $attribute->id }}" name="attributes[{{ $attribute->id }}]" value="{{ is_array($current) ? '' : $current }}" class="span6">
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    <div class="control-group {{ $errors->has('key_features') ? 'error' : '' }}">
        <label class="control-label" for="key_features">Key Features</label>
        <div class="controls">
            <textarea name="key_features" id="key_features" class="span6 product-wide-input" rows="6" placeholder="One feature per line">{{ $keyFeaturesValue }}</textarea>
            <p class="help-block">One feature per line.</p>
        </div>
    </div>

    <div class="control-group {{ $errors->has('specifications') ? 'error' : '' }}">
        <label class="control-label" for="specifications">Specifications</label>
        <div class="controls">
            <textarea name="specifications" id="specifications" class="span6 product-wide-input" rows="12" placeholder="[Basic Information]&#10;Processor: Intel Core i5&#10;Memory: 16GB">{{ $specificationsValue }}</textarea>
            <div class="spec-toolbar">
                <button type="button" class="btn btn-small" id="load-spec-template"><i class="icon-list-alt"></i> Load category template</button>
                <button type="button" class="btn btn-small" id="preview-specifications-btn" aria-expanded="false" aria-controls="specifications-live-preview"><i class="icon-eye-open"></i> Preview table</button>
                <span id="spec-template-status" class="help-inline"></span>
            </div>
            <p class="help-block">Paste a specification table from a product page or Word and its sections and rows will be converted automatically. Manual format: <strong>[Section]</strong>, then one <strong>Label: Value</strong> per line (indent wrapped continuation lines by 4 spaces).</p>
            <p><span id="specification-paste-status" class="help-inline" aria-live="polite"></span></p>
            <div id="specifications-live-preview" class="spec-preview-box" hidden></div>
        </div>
    </div>

    <div class="control-group {{ $errors->has('product_description') ? 'error' : '' }}">
        <label class="control-label" for="product_description">Product Description</label>
        <div class="controls">
            <div class="product-description-editor-wrap">
                <textarea id="product_description" name="product_description" class="cleditor product-description-editor" rows="8" data-rich-paste="true">{{ $productDescriptionValue }}</textarea>
            </div>
            <p class="help-block">Paste from Word or another product page. Tables, colors, spacing, and text styles are kept where safe.</p>
        </div>
    </div>

    <div class="control-group {{ $errors->has('regular_price') ? 'error' : '' }}">
        <label class="control-label" for="regular_price">Regular Price</label>
        <div class="controls">
            <input type="number" min="0" step="0.01" name="regular_price" id="regular_price" value="{{ old('regular_price', $editingProduct->regular_price ?? '') }}" class="span6" required>
            @if($errors->has('regular_price'))<span class="help-inline">{{ $errors->first('regular_price') }}</span>@else<p class="help-block">Required. This is the product's normal price.</p>@endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('offer_price') ? 'error' : '' }}">
        <label class="control-label" for="offer_price">Offer Price (optional)</label>
        <div class="controls">
            <input type="number" min="0" step="0.01" name="offer_price" id="offer_price" value="{{ old('offer_price', $editingProduct->offer_price ?? '') }}" class="span6">
            @if($errors->has('offer_price'))<span class="help-inline">{{ $errors->first('offer_price') }}</span>@else<p class="help-block">Used only when lower than Regular Price. Equal or higher values are ignored.</p>@endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('purchase_price') ? 'error' : '' }}">
        <label class="control-label" for="purchase_price">Purchase Price</label>
        <div class="controls">
            <input type="number" min="0" step="0.01" name="purchase_price" id="purchase_price" value="{{ old('purchase_price', $editingProduct->purchase_price ?? '0') }}" class="span6" required>
            @if($errors->has('purchase_price'))<span class="help-inline">{{ $errors->first('purchase_price') }}</span>@else<p class="help-block">Private purchase price used for inventory valuation and profit reports.</p>@endif
        </div>
    </div>

    <div class="control-group">
        <div class="control-label">Homepage Sections</div>
        <div class="controls">
            <label class="checkbox inline" for="top_product"><input type="checkbox" id="top_product" name="top_product" value="1" {{ $featuredChecked ? 'checked' : '' }}> Featured product</label>
            <label class="checkbox inline" for="is_new_arrival"><input type="checkbox" id="is_new_arrival" name="is_new_arrival" value="1" {{ $newArrivalChecked ? 'checked' : '' }}> New arrival</label>
        </div>
    </div>

    <div class="control-group {{ $errors->has('publication_status') ? 'error' : '' }}">
        <label class="control-label" for="publication_status">Product Visibility</label>
        <div class="controls">
            <select id="publication_status" name="publication_status" class="span6">
                <option value="1" {{ $selectedVisibility === '1' ? 'selected' : '' }}>Published — visible on storefront</option>
                <option value="0" {{ $selectedVisibility === '0' ? 'selected' : '' }}>Unpublished — hidden from storefront</option>
            </select>
            <p class="help-block">Unpublished products remain in admin and can be published again later.</p>
        </div>
    </div>

    <div class="control-group {{ $errors->has('product_condition') ? 'error' : '' }}">
        <label class="control-label" for="product_condition">Product Condition</label>
        <div class="controls">
            <select id="product_condition" name="product_condition" class="span6">
                <option value="In Stock" {{ $selectedCondition === 'In Stock' ? 'selected' : '' }}>In Stock</option>
                <option value="Out Of Stock" {{ $selectedCondition === 'Out Of Stock' ? 'selected' : '' }}>Stock Out</option>
            </select>
        </div>
    </div>

    <div class="control-group {{ $errors->has('stock_quantity') ? 'error' : '' }}">
        <label class="control-label" for="stock_quantity">Stock Quantity</label>
        <div class="controls">
            <input type="number" min="0" name="stock_quantity" id="stock_quantity" value="{{ old('stock_quantity', $editingProduct->stock_quantity ?? 0) }}" class="span6">
        </div>
    </div>

    @include('admin.components.multi-industry-product-fields')

    <div class="control-group {{ $errors->has('warranty') ? 'error' : '' }}">
        <label class="control-label" for="warranty">Warranty</label>
        <div class="controls">
            <input type="text" name="warranty" id="warranty" value="{{ old('warranty', $editingProduct->warranty ?? '') }}" class="span6" placeholder="Leave blank for No Warranty">
        </div>
    </div>

    <div class="control-group {{ $errors->has('product_image') ? 'error' : '' }}">
        <label class="control-label" for="product_image">Product Image</label>
        <div class="controls">
            <input class="input-file uniform_on" name="product_image" id="product_image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            @if($isEdit && $editingProduct)
                <input type="hidden" name="product_old_image" value="{{ $editingProduct->product_image }}">
                <div class="product-current-image">
                    <img src="{{ $editingProduct->image_url }}" width="60" height="60" alt="{{ $editingProduct->product_name }}" style="object-fit:contain;border:1px solid #ddd;border-radius:4px;background:#fff;padding:2px">
                    @if($hasCustomPrimaryImage)
                        <label class="checkbox inline" for="remove_product_image" style="margin-left:10px">
                            <input type="checkbox" id="remove_product_image" name="remove_product_image" value="1" {{ old('remove_product_image') ? 'checked' : '' }}> Remove current image
                        </label>
                    @endif
                </div>
            @endif
            <div id="primary-image-preview" class="product-preview-strip"></div>
            <p class="help-block">Primary image shown on product cards. JPG, PNG or WebP, maximum 5MB.</p>
            @if($errors->has('product_image'))<span class="help-inline">{{ $errors->first('product_image') }}</span>@endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('gallery_images') || $errors->has('gallery_images.*') ? 'error' : '' }}">
        <label class="control-label" for="gallery_images">Gallery Images</label>
        <div class="controls">
            @if($isEdit && $editingProduct)
                @php $galleryImages = array_values(array_filter((array) $editingProduct->gallery_images)); @endphp
                @if($galleryImages)
                    <div class="product-gallery-grid">
                        @foreach($galleryImages as $galleryImage)
                            <label class="product-gallery-item">
                                <img src="{{ asset($galleryImage) }}" alt="Product gallery image">
                                <span><input type="checkbox" name="remove_gallery_images[]" value="{{ $galleryImage }}" {{ in_array($galleryImage, $removedGalleryOld, true) ? 'checked' : '' }}> Remove</span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="muted">No gallery images uploaded yet.</p>
                @endif
            @endif
            <input class="input-file" name="gallery_images[]" id="gallery_images" type="file" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            <p class="help-block">{{ $isEdit ? 'Add up to 10 new JPG, PNG or WebP images per update. Each image can be up to 5MB.' : 'Select up to 10 images at once. Each image can be up to 5MB.' }}</p>
            <div id="new-gallery-preview" class="product-preview-strip"></div>
            @if($errors->has('gallery_images'))<span class="help-inline">{{ $errors->first('gallery_images') }}</span>@endif
            @if($errors->has('gallery_images.*'))<span class="help-inline">{{ $errors->first('gallery_images.*') }}</span>@endif
        </div>
    </div>

    <div class="control-group {{ $errors->has('seo_title') ? 'error' : '' }}">
        <label class="control-label" for="seo_title">SEO Title</label>
        <div class="controls">
            <input type="text" name="seo_title" id="seo_title" value="{{ old('seo_title', $editingProduct->seo_title ?? '') }}" class="span6 product-wide-input" maxlength="255">
        </div>
    </div>

    <div class="control-group {{ $errors->has('seo_description') ? 'error' : '' }}">
        <label class="control-label" for="seo_description">SEO Description</label>
        <div class="controls">
            <textarea name="seo_description" id="seo_description" class="span6 product-wide-input" rows="3">{{ old('seo_description', $editingProduct->seo_description ?? '') }}</textarea>
        </div>
    </div>

    <div class="form-actions product-form-actions">
        @if($isEdit)
            <button type="submit" name="submit_action" value="save" class="btn btn-primary">Update</button>
            <button type="submit" name="submit_action" value="continue" class="btn btn-info">Update &amp; Continue Editing</button>
            @if($editingProduct && $editingProduct->publication_status)
                <a href="{{ url('/product-details/'.$editingProduct->id) }}" target="_blank" rel="noopener noreferrer" class="btn btn-success"><i class="icon-external-link"></i> View on Storefront</a>
            @endif
        @else
            <button type="submit" class="btn btn-primary">Submit</button>
        @endif
        <a href="{{ url('/manage-product') }}" class="btn">Cancel</a>
    </div>
</fieldset>

<script>
window.LucentProductFormConfig = {
    specificationTemplates: @json($specificationTemplates),
    brandCompanyMap: @json($manufacturer->pluck('company_id', 'manufacturer_id')->all())
};
</script>
<script src="{{ asset('asset/expert-admin/js/product-form.js') }}?v={{ file_exists(public_path('asset/expert-admin/js/product-form.js')) ? filemtime(public_path('asset/expert-admin/js/product-form.js')) : time() }}"></script>
