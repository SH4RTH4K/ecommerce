@php
    $editingProduct = isset($product_info) ? $product_info : null;
    $hasOldInput = count(old()) > 0;
    $profile = old('industry_profile', $editingProduct->industry_profile ?? 'general');
    $variantRows = old('variants', isset($productVariants) ? $productVariants->map(function($row){ return (array)$row; })->all() : []);
    $lotRows = old('lots', isset($productLots) ? $productLots->map(function($row){ return (array)$row; })->all() : []);
    $prescriptionChecked = $hasOldInput ? (bool) old('prescription_required') : (bool) ($editingProduct->prescription_required ?? false);
@endphp
<style>
.industry-card{box-sizing:border-box;max-width:100%;margin:16px 0;padding:16px 18px;border:1px solid #d7e3ea;border-radius:7px;background:#f8fbfc}
.industry-card h4{margin:0 0 5px;color:#164b6b}
.industry-card .industry-intro{color:#6d808c;margin-bottom:14px}
.industry-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.industry-field{min-width:0}
.industry-field label{display:block;font-weight:600;margin-bottom:4px}
.industry-field label.checkbox{display:inline-flex;align-items:center;gap:8px;margin-top:24px}
.industry-field input,.industry-field select,.industry-field textarea{width:100%;box-sizing:border-box;max-width:100%}
.industry-field input[type="checkbox"]{width:auto;margin:0}
.industry-table-wrap{max-width:100%;overflow-x:auto}
.industry-table{width:100%;margin-top:10px;border-collapse:collapse}
.industry-table th{text-align:left;color:#617783;font-size:12px;padding:4px 6px 6px}
.industry-table td{padding:4px 6px;vertical-align:middle}
.industry-table input{width:100%;box-sizing:border-box;min-width:0}
.industry-table input[type="checkbox"]{width:auto}
.industry-table .small-number{min-width:80px}
.industry-add{margin-top:9px}
.industry-remove{white-space:nowrap}
.industry-empty-note{margin:6px 0 0;color:#6d808c;font-size:12px}
.profile-fields{display:none}
.profile-fields.visible{display:block}
@media(max-width:800px){
    .industry-grid{grid-template-columns:1fr}
    .industry-field label.checkbox{margin-top:8px}
    .industry-table,.industry-table tbody,.industry-table tr,.industry-table td{display:block;width:100%;box-sizing:border-box}
    .industry-table thead{display:none}
    .industry-table tr{margin-bottom:10px;padding:10px;border:1px solid #d7e3ea;border-radius:6px;background:#fff}
    .industry-table td{padding:4px 0}
    .industry-table td[data-label]:before{content:attr(data-label);display:block;margin-bottom:3px;color:#516875;font-size:11px;font-weight:700}
}
</style>
<section class="industry-card">
    <h4>Product type &amp; optional business details</h4>
    <p class="industry-intro">Choose the closest product type. This reveals only relevant fields; category attributes still control storefront filters.</p>
    <div class="industry-grid">
        <div class="industry-field">
            <label for="industry_profile">Product type</label>
            <select id="industry_profile" name="industry_profile" required>
                <option value="general" {{ $profile==='general'?'selected':'' }}>General merchandise</option>
                <option value="technology" {{ $profile==='technology'?'selected':'' }}>Technology / electronics</option>
                <option value="clothing" {{ $profile==='clothing'?'selected':'' }}>Clothing / fashion</option>
                <option value="food" {{ $profile==='food'?'selected':'' }}>Food / grocery</option>
                <option value="medicine" {{ $profile==='medicine'?'selected':'' }}>Medicine / healthcare</option>
            </select>
        </div>
        <div class="industry-field profile-fields" data-profiles="food medicine">
            <label for="storage_instructions">Storage instructions</label>
            <input id="storage_instructions" name="storage_instructions" value="{{ old('storage_instructions',$editingProduct->storage_instructions ?? '') }}" placeholder="Example: Store below 25°C in a dry place">
        </div>
    </div>
    <div class="profile-fields" data-profiles="food">
        <div class="industry-field" style="margin-top:10px">
            <label for="allergen_information">Ingredients / allergen information</label>
            <textarea id="allergen_information" name="allergen_information" rows="3" placeholder="Example: Contains milk and nuts">{{ old('allergen_information',$editingProduct->allergen_information ?? '') }}</textarea>
        </div>
    </div>
    <div class="profile-fields" data-profiles="medicine" style="margin-top:10px">
        <div class="industry-grid">
            <div class="industry-field"><label for="generic_name">Generic name</label><input id="generic_name" name="generic_name" value="{{ old('generic_name',$editingProduct->generic_name ?? '') }}"></div>
            <div class="industry-field"><label for="strength">Strength</label><input id="strength" name="strength" value="{{ old('strength',$editingProduct->strength ?? '') }}" placeholder="Example: 500 mg"></div>
            <div class="industry-field"><label for="dosage_form">Dosage form</label><input id="dosage_form" name="dosage_form" value="{{ old('dosage_form',$editingProduct->dosage_form ?? '') }}" placeholder="Tablet, capsule, syrup..."></div>
            <div class="industry-field"><label class="checkbox" for="prescription_required"><input type="checkbox" id="prescription_required" name="prescription_required" value="1" {{ $prescriptionChecked ? 'checked' : '' }}> Prescription required</label></div>
        </div>
        <p class="help-block">These fields support catalog and stock traceability. They do not by themselves establish regulatory compliance.</p>
    </div>
</section>

<section class="industry-card" id="variant-card">
    <h4>Variants (optional)</h4>
    <p class="industry-intro">Use for size, color, pack size, capacity, or any sellable choice with its own SKU and stock.</p>
    <div class="industry-table-wrap">
        <table class="industry-table" id="variant-table" @if(!$variantRows) hidden @endif>
            <thead><tr><th>Variant name</th><th>SKU</th><th>Barcode</th><th>Price +/-</th><th>Stock</th><th>Active</th><th></th></tr></thead>
            <tbody id="variant-rows">
                @foreach($variantRows as $index=>$row)
                    @php
                        $variantActive = $hasOldInput ? !empty($row['is_active']) : (bool) ($row['is_active'] ?? true);
                    @endphp
                    <tr>
                        <td data-label="Variant name"><input name="variants[{{ $index }}][name]" value="{{ $row['name'] ?? '' }}" placeholder="Blue / XL / 1 kg" aria-label="Variant name"></td>
                        <td data-label="SKU"><input name="variants[{{ $index }}][sku]" value="{{ $row['sku'] ?? '' }}" aria-label="Variant SKU"></td>
                        <td data-label="Barcode"><input name="variants[{{ $index }}][barcode]" value="{{ $row['barcode'] ?? '' }}" aria-label="Variant barcode"></td>
                        <td data-label="Price +/-"><input type="number" step="0.01" name="variants[{{ $index }}][price_adjustment]" value="{{ $row['price_adjustment'] ?? 0 }}" aria-label="Variant price adjustment"></td>
                        <td data-label="Stock"><input class="small-number" type="number" min="0" name="variants[{{ $index }}][stock_quantity]" value="{{ $row['stock_quantity'] ?? 0 }}" aria-label="Variant stock quantity"></td>
                        <td data-label="Active"><input type="checkbox" name="variants[{{ $index }}][is_active]" value="1" {{ $variantActive ? 'checked' : '' }} aria-label="Variant active"></td>
                        <td><button type="button" class="btn btn-small industry-remove">Remove</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="industry-empty-note" id="variant-empty-note" @if($variantRows) hidden @endif>No variants added yet. Click below to add size, color, or pack options.</p>
    <button type="button" class="btn btn-small industry-add" data-add-row="variant"><i class="icon-plus"></i> Add variant</button>
</section>

<section class="industry-card profile-fields" id="lot-card" data-profiles="food medicine">
    <h4>Batch / lot traceability (optional)</h4>
    <p class="industry-intro">Track expiry-sensitive inventory by lot. Quantities here are traceability records; the main stock quantity remains the current sellable total.</p>
    <div class="industry-table-wrap">
        <table class="industry-table" id="lot-table" @if(!$lotRows) hidden @endif>
            <thead><tr><th>Lot number</th><th>Manufactured</th><th>Expires</th><th>Quantity</th><th>Supplier reference</th><th></th></tr></thead>
            <tbody id="lot-rows">
                @foreach($lotRows as $index=>$row)
                    <tr>
                        <td data-label="Lot number"><input name="lots[{{ $index }}][lot_number]" value="{{ $row['lot_number'] ?? '' }}" aria-label="Lot number"></td>
                        <td data-label="Manufactured"><input type="date" name="lots[{{ $index }}][manufactured_at]" value="{{ $row['manufactured_at'] ?? '' }}" aria-label="Manufactured date"></td>
                        <td data-label="Expires"><input type="date" name="lots[{{ $index }}][expires_at]" value="{{ $row['expires_at'] ?? '' }}" aria-label="Expiry date"></td>
                        <td data-label="Quantity"><input type="number" min="0" name="lots[{{ $index }}][quantity]" value="{{ $row['quantity'] ?? 0 }}" aria-label="Lot quantity"></td>
                        <td data-label="Supplier reference"><input name="lots[{{ $index }}][supplier_reference]" value="{{ $row['supplier_reference'] ?? '' }}" aria-label="Supplier reference"></td>
                        <td><button type="button" class="btn btn-small industry-remove">Remove</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="industry-empty-note" id="lot-empty-note" @if($lotRows) hidden @endif>No batch/lot rows added yet.</p>
    <button type="button" class="btn btn-small industry-add" data-add-row="lot"><i class="icon-plus"></i> Add lot</button>
</section>

<script>
document.addEventListener('DOMContentLoaded',function(){
    var profile=document.getElementById('industry_profile'),
        variantIndex={{ count($variantRows) }},
        lotIndex={{ count($lotRows) }};

    function syncTableVisibility(type){
        var tbody=document.getElementById(type+'-rows'),
            table=document.getElementById(type+'-table'),
            note=document.getElementById(type+'-empty-note'),
            hasRows=tbody && tbody.children.length > 0;
        if(table)table.hidden=!hasRows;
        if(note)note.hidden=hasRows;
    }

    function refresh(){
        if(!profile)return;
        document.querySelectorAll('.profile-fields').forEach(function(el){
            el.classList.toggle('visible',(el.getAttribute('data-profiles')||'').split(' ').indexOf(profile.value)!==-1);
        });
    }

    function row(type,index){
        if(type==='variant'){
            return '<tr>'+
                '<td data-label="Variant name"><input name="variants['+index+'][name]" placeholder="Blue / XL / 1 kg" aria-label="Variant name"></td>'+
                '<td data-label="SKU"><input name="variants['+index+'][sku]" aria-label="Variant SKU"></td>'+
                '<td data-label="Barcode"><input name="variants['+index+'][barcode]" aria-label="Variant barcode"></td>'+
                '<td data-label="Price +/-"><input type="number" step="0.01" name="variants['+index+'][price_adjustment]" value="0" aria-label="Variant price adjustment"></td>'+
                '<td data-label="Stock"><input class="small-number" type="number" min="0" name="variants['+index+'][stock_quantity]" value="0" aria-label="Variant stock quantity"></td>'+
                '<td data-label="Active"><input type="checkbox" name="variants['+index+'][is_active]" value="1" checked aria-label="Variant active"></td>'+
                '<td><button type="button" class="btn btn-small industry-remove">Remove</button></td>'+
            '</tr>';
        }
        return '<tr>'+
            '<td data-label="Lot number"><input name="lots['+index+'][lot_number]" aria-label="Lot number"></td>'+
            '<td data-label="Manufactured"><input type="date" name="lots['+index+'][manufactured_at]" aria-label="Manufactured date"></td>'+
            '<td data-label="Expires"><input type="date" name="lots['+index+'][expires_at]" aria-label="Expiry date"></td>'+
            '<td data-label="Quantity"><input type="number" min="0" name="lots['+index+'][quantity]" value="0" aria-label="Lot quantity"></td>'+
            '<td data-label="Supplier reference"><input name="lots['+index+'][supplier_reference]" aria-label="Supplier reference"></td>'+
            '<td><button type="button" class="btn btn-small industry-remove">Remove</button></td>'+
        '</tr>';
    }

    document.querySelectorAll('[data-add-row]').forEach(function(button){
        button.addEventListener('click',function(){
            var type=button.getAttribute('data-add-row'),
                body=document.getElementById(type+'-rows'),
                index=type==='variant'?variantIndex++:lotIndex++;
            if(!body)return;
            body.insertAdjacentHTML('beforeend',row(type,index));
            syncTableVisibility(type);
        });
    });

    document.addEventListener('click',function(event){
        if(event.target.classList.contains('industry-remove')){
            var tr=event.target.closest('tr');
            var tbody=tr?tr.parentNode:null;
            if(tr)tr.remove();
            if(tbody&&tbody.id==='variant-rows')syncTableVisibility('variant');
            if(tbody&&tbody.id==='lot-rows')syncTableVisibility('lot');
        }
    });

    if(profile)profile.addEventListener('change',refresh);
    refresh();
    syncTableVisibility('variant');
    syncTableVisibility('lot');
});
</script>
