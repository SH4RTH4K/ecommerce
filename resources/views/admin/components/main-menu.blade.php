@php
    $adminPerms = (array) session('admin_permissions', []);
    $hasAdminPerm = function ($perm) use ($adminPerms) {
        return !empty($adminPerms) && in_array($perm, $adminPerms, true);
    };
    $active = function ($patterns) {
        foreach ((array)$patterns as $pattern) if (request()->is($pattern)) return 'is-active';
        return '';
    };
    $groupOpen = function ($patterns) {
        foreach ((array)$patterns as $pattern) if (request()->is($pattern)) return 'is-open';
        return '';
    };
@endphp
<aside id="sidebar-left" class="span2" aria-label="Administration navigation">
    <div id="admin-sidebar-drawer" class="sidebar-nav nav-collapse collapse">
        <div class="admin-menu-intro">
            <span class="admin-menu-mark"><i class="icon-dashboard" aria-hidden="true"></i></span>
            <div class="admin-menu-brand"><strong>Control Center</strong><small>Store administration</small></div>
            <button type="button" class="admin-menu-collapse" data-menu-collapse aria-label="Collapse navigation" title="Collapse navigation"><i class="icon-chevron-left" aria-hidden="true"></i></button>
        </div>
        <div class="admin-mobile-quickbar" aria-label="Mobile quick alerts">
            <a href="{{ url('/admin-notifications') }}" title="Unread notifications"><span>Alerts</span><b>{{ $adminHeaderCounts['notifications'] }}</b></a>
            @if($hasAdminPerm('orders'))<a href="{{ url('/manage-orders?status=pending') }}" title="Orders requiring action"><span>Orders</span><b>{{ $adminHeaderCounts['orders'] }}</b></a>@endif
            @if($hasAdminPerm('inventory'))<a href="{{ url('/inventory?filter=low') }}" title="Inventory alerts"><span>Stock</span><b>{{ $adminHeaderCounts['inventory'] }}</b></a>@endif
            @if($hasAdminPerm('customers'))<a href="{{ url('/customer-inbox') }}" title="Customer inbox"><span>Inbox</span><b>{{ $adminHeaderCounts['messages'] }}</b></a>@endif
        </div>
        <div class="admin-menu-search"><label for="admin-menu-search" class="admin-sr-only">Find an admin tool</label><i class="icon-search" aria-hidden="true"></i><input id="admin-menu-search" name="admin_menu_search" type="search" data-menu-search placeholder="Find an admin tool…" aria-label="Find an admin tool"><button type="button" data-menu-search-clear aria-label="Clear navigation search">×</button></div>
        <nav class="admin-menu">
            <a class="admin-menu-link admin-menu-dashboard {{ $active('dashboard') }}" href="{{ route('admin.dashboard') }}" title="Dashboard"><i class="icon-dashboard" aria-hidden="true"></i><span>Dashboard</span></a>

            <section class="admin-menu-group {{ $groupOpen(['add-product','manage-product','edit-product/*','pc-builder-settings','manage-category','add-category','edit-category/*','manage-subCategory','add-subCategory','edit-subCategory/*','manage-manufacturer','add-manufacturer','edit-manufacturer/*','catalog-hierarchy*','catalog-imports*','catalog-attributes*']) }}" data-menu-group="catalog">
                <button type="button" class="admin-menu-group-toggle" data-menu-toggle aria-expanded="false"><i class="icon-shopping-cart" aria-hidden="true"></i><span>Catalog</span><i class="icon-chevron-down admin-menu-chevron" aria-hidden="true"></i></button>
                <div class="admin-menu-items">
                    <a class="admin-menu-link {{ $active(['manage-category','add-category','edit-category/*']) }}" href="{{ url('/manage-category') }}"><i class="icon-folder-open" aria-hidden="true"></i><span>Step 1 · Categories</span></a>
                    <a class="admin-menu-link admin-menu-sub {{ $active('add-category') }}" href="{{ url('/add-category') }}"><i class="icon-plus" aria-hidden="true"></i><span>Add Category</span></a>
                    <a class="admin-menu-link {{ $active(['manage-subCategory','add-subCategory','edit-subCategory/*']) }}" href="{{ url('/manage-subCategory') }}"><i class="icon-sitemap" aria-hidden="true"></i><span>Step 2 · Subcategories</span></a>
                    <a class="admin-menu-link admin-menu-sub {{ $active('add-subCategory') }}" href="{{ url('/add-subCategory') }}"><i class="icon-plus" aria-hidden="true"></i><span>Add Subcategory</span></a>
                    <a class="admin-menu-link {{ $active(['catalog-hierarchy*','manage-manufacturer','manage-manufacturers','add-manufacturer','edit-manufacturer/*']) }}" href="{{ url('/catalog-hierarchy') }}"><i class="icon-certificate" aria-hidden="true"></i><span>Step 3 · Companies, Brands &amp; Product Lines (optional)</span></a>
                    <a class="admin-menu-link admin-menu-sub {{ $active(['manage-manufacturer','manage-manufacturers']) }}" href="{{ url('/manage-manufacturer') }}"><i class="icon-star" aria-hidden="true"></i><span>Featured Brands</span></a>
                    <a class="admin-menu-link {{ $active('catalog-imports*') }}" href="{{ url('/catalog-imports') }}"><i class="icon-download-alt" aria-hidden="true"></i><span>Catalog Import Center</span></a>
                    <a class="admin-menu-link {{ $active('catalog-attributes*') }}" href="{{ url('/catalog-attributes') }}"><i class="icon-list-alt" aria-hidden="true"></i><span>Step 4 · Product Attributes</span></a>
                    <a class="admin-menu-link {{ $active('pc-builder-settings') }}" href="{{ url('/pc-builder-settings') }}"><i class="icon-wrench" aria-hidden="true"></i><span>PC Builder Rules</span></a>
                    <a class="admin-menu-link {{ $active(['add-product','manage-product','edit-product/*']) }}" href="{{ url('/manage-product') }}"><i class="icon-shopping-cart" aria-hidden="true"></i><span>Step 5 · Products</span></a>
                    <a class="admin-menu-link admin-menu-sub {{ $active('add-product') }}" href="{{ url('/add-product') }}"><i class="icon-plus" aria-hidden="true"></i><span>Add Product</span></a>
                </div>
            </section>

            <section class="admin-menu-group {{ $groupOpen(['manage-orders*','returns*','sales-reports*','payment-methods*','delivery-zones*']) }}" data-menu-group="sales">
                <button type="button" class="admin-menu-group-toggle" data-menu-toggle aria-expanded="false"><i class="icon-file-alt" aria-hidden="true"></i><span>Sales</span><i class="icon-chevron-down admin-menu-chevron" aria-hidden="true"></i></button>
                <div class="admin-menu-items">
                    <a class="admin-menu-link {{ $active('manage-orders*') }}" href="{{ url('/manage-orders') }}"><i class="icon-file-alt" aria-hidden="true"></i><span>Orders</span>@if($adminHeaderCounts['orders'])<b>{{ $adminHeaderCounts['orders'] }}</b>@endif</a>
                    <a class="admin-menu-link {{ $active('returns*') }}" href="{{ url('/returns') }}"><i class="icon-undo" aria-hidden="true"></i><span>Returns &amp; Refunds</span></a>
                    <a class="admin-menu-link {{ $active('sales-reports*') }}" href="{{ url('/sales-reports') }}"><i class="icon-bar-chart" aria-hidden="true"></i><span>Sales &amp; Profit Reports</span></a>
                    <a class="admin-menu-link {{ $active('payment-methods*') }}" href="{{ url('/payment-methods') }}"><i class="icon-credit-card" aria-hidden="true"></i><span>Payments &amp; EMI</span></a>
                    <a class="admin-menu-link {{ $active('delivery-zones*') }}" href="{{ url('/delivery-zones') }}"><i class="icon-truck" aria-hidden="true"></i><span>Delivery Zones</span></a>
                </div>
            </section>

            <section class="admin-menu-group {{ $groupOpen(['inventory*','purchasing*','purchase-orders*','suppliers*','stock-locations*','stock-transfers*','stock-alerts*']) }}" data-menu-group="inventory">
                <button type="button" class="admin-menu-group-toggle" data-menu-toggle aria-expanded="false"><i class="icon-tasks" aria-hidden="true"></i><span>Inventory</span><i class="icon-chevron-down admin-menu-chevron" aria-hidden="true"></i></button>
                <div class="admin-menu-items">
                    <a class="admin-menu-link {{ $active('inventory*') }}" href="{{ url('/inventory') }}"><i class="icon-tasks" aria-hidden="true"></i><span>Stock Overview</span></a>
                    <a class="admin-menu-link {{ $active(['purchasing*','purchase-orders*','suppliers*']) }}" href="{{ url('/purchasing') }}"><i class="icon-truck" aria-hidden="true"></i><span>Suppliers &amp; Purchasing</span></a>
                    <a class="admin-menu-link {{ $active(['stock-locations*','stock-transfers*']) }}" href="{{ url('/stock-locations') }}"><i class="icon-map-marker" aria-hidden="true"></i><span>Locations &amp; Transfers</span></a>
                    <a class="admin-menu-link {{ $active('stock-alerts*') }}" href="{{ url('/stock-alerts') }}"><i class="icon-bullhorn" aria-hidden="true"></i><span>Stock Alerts</span></a>
                </div>
            </section>

            <section class="admin-menu-group {{ $groupOpen(['customer-inbox*','service-claims*','review/*','question/*']) }}" data-menu-group="customers">
                <button type="button" class="admin-menu-group-toggle" data-menu-toggle aria-expanded="false"><i class="icon-group" aria-hidden="true"></i><span>Customers</span><i class="icon-chevron-down admin-menu-chevron" aria-hidden="true"></i></button>
                <div class="admin-menu-items">
                    <a class="admin-menu-link {{ $active('customer-inbox*') }}" href="{{ url('/customer-inbox') }}"><i class="icon-comments" aria-hidden="true"></i><span>Customer Inbox</span>@if($adminHeaderCounts['messages'])<b>{{ $adminHeaderCounts['messages'] }}</b>@endif</a>
                    <a class="admin-menu-link {{ $active('service-claims*') }}" href="{{ url('/service-claims') }}"><i class="icon-legal" aria-hidden="true"></i><span>Warranty &amp; RMA</span></a>
                </div>
            </section>

            <section class="admin-menu-group {{ $groupOpen(['coupons*','abandoned-carts*','marketing-campaigns*','banner-management*','top-bar-management*','homepage-feature-cards*']) }}" data-menu-group="marketing">
                <button type="button" class="admin-menu-group-toggle" data-menu-toggle aria-expanded="false"><i class="icon-bullhorn" aria-hidden="true"></i><span>Marketing</span><i class="icon-chevron-down admin-menu-chevron" aria-hidden="true"></i></button>
                <div class="admin-menu-items">
                    <a class="admin-menu-link {{ $active('coupons*') }}" href="{{ url('/coupons') }}"><i class="icon-tags" aria-hidden="true"></i><span>Coupons &amp; Offers</span></a>
                    <a class="admin-menu-link {{ $active('abandoned-carts*') }}" href="{{ url('/abandoned-carts') }}"><i class="icon-repeat" aria-hidden="true"></i><span>Cart Recovery</span></a>
                    <a class="admin-menu-link {{ $active('marketing-campaigns*') }}" href="{{ url('/marketing-campaigns') }}"><i class="icon-envelope-alt" aria-hidden="true"></i><span>Customer Campaigns</span></a>
                    <a class="admin-menu-link {{ $active('banner-management*') }}" href="{{ url('/banner-management') }}"><i class="icon-picture" aria-hidden="true"></i><span>Homepage Banners</span></a>
                    <a class="admin-menu-link {{ $active('homepage-feature-cards*') }}" href="{{ route('admin.homepage-feature-cards') }}"><i class="icon-th-large" aria-hidden="true"></i><span>Homepage Feature Cards</span></a>
                    <a class="admin-menu-link {{ $active('top-bar-management*') }}" href="{{ url('/top-bar-management') }}"><i class="icon-bullhorn" aria-hidden="true"></i><span>Top Bar &amp; Contacts</span></a>
                </div>
            </section>

            <section class="admin-menu-group {{ $groupOpen(['site-customization*','storefront-navbar*','admin/storefront-navbar*']) }}" data-menu-group="website">
                <button type="button" class="admin-menu-group-toggle" data-menu-toggle aria-expanded="false"><i class="icon-globe" aria-hidden="true"></i><span>Website</span><i class="icon-chevron-down admin-menu-chevron" aria-hidden="true"></i></button>
                <div class="admin-menu-items">
                    <a class="admin-menu-link {{ $active('site-customization*') }}" href="{{ url('/site-customization') }}"><i class="icon-cogs" aria-hidden="true"></i><span>Website Settings</span></a>
                    @if(in_array('view_storefront_navbar',(array)session('admin_permissions',[])))
                        <a class="admin-menu-link {{ $active(['storefront-navbar*','admin/storefront-navbar*']) }}" href="{{ route('admin.storefront-navbar.index') }}"><i class="icon-list" aria-hidden="true"></i><span>Navbar Management</span></a>
                    @endif
                </div>
            </section>

            @if(in_array('staff',(array)session('admin_permissions',[])))
            <section class="admin-menu-group {{ $groupOpen(['admin-users*','admin-roles*','admin-activity*']) }}" data-menu-group="administration">
                <button type="button" class="admin-menu-group-toggle" data-menu-toggle aria-expanded="false"><i class="icon-user" aria-hidden="true"></i><span>Administration</span><i class="icon-chevron-down admin-menu-chevron" aria-hidden="true"></i></button>
                <div class="admin-menu-items">
                    <a class="admin-menu-link {{ $active(['admin-users*','admin-roles*']) }}" href="{{ url('/admin-users') }}"><i class="icon-group" aria-hidden="true"></i><span>Administrators &amp; Roles</span></a>
                    <a class="admin-menu-link {{ $active('admin-activity*') }}" href="{{ url('/admin-activity') }}"><i class="icon-list-alt" aria-hidden="true"></i><span>Activity Audit Log</span></a>
                </div>
            </section>
            @endif

            <section class="admin-menu-group {{ $groupOpen(['admin-notifications*','product-code-configuration*','system-health*','system-monitor*','integrations*','recycle-bin*','orphan-media*']) }}" data-menu-group="system">
                <button type="button" class="admin-menu-group-toggle" data-menu-toggle aria-expanded="false"><i class="icon-cogs" aria-hidden="true"></i><span>System</span><i class="icon-chevron-down admin-menu-chevron" aria-hidden="true"></i></button>
                <div class="admin-menu-items">
                    <a class="admin-menu-link {{ $active('admin-notifications*') }}" href="{{ url('/admin-notifications') }}"><i class="icon-bell" aria-hidden="true"></i><span>Notifications</span>@if($adminHeaderCounts['notifications'])<b>{{ $adminHeaderCounts['notifications'] }}</b>@endif</a>
                    @if(in_array('view_recycle_bin',(array)session('admin_permissions',[])))<a class="admin-menu-link {{ $active('recycle-bin*') }}" href="{{ url('/recycle-bin') }}"><i class="icon-trash" aria-hidden="true"></i><span>Recycle Bin</span></a>@endif
                    @if(in_array('view_orphan_media',(array)session('admin_permissions',[])))<a class="admin-menu-link {{ $active('orphan-media*') }}" href="{{ url('/orphan-media') }}"><i class="icon-hdd" aria-hidden="true"></i><span>Orphan Media</span></a>@endif
                    @if(in_array('settings',(array)session('admin_permissions',[])))<a class="admin-menu-link {{ $active('product-code-configuration*') }}" href="{{ url('/product-code-configuration') }}"><i class="icon-barcode" aria-hidden="true"></i><span>Product Code Configuration</span></a>@endif
                    @if(in_array('settings',(array)session('admin_permissions',[])))<a class="admin-menu-link {{ $active('system-health*') }}" href="{{ url('/system-health') }}"><i class="icon-stethoscope" aria-hidden="true"></i><span>System Health &amp; Backups</span></a>@endif
                    @if(in_array('settings',(array)session('admin_permissions',[])))<a class="admin-menu-link {{ $active('admin/system/*') }}" href="{{ route('admin.application-update') }}"><i class="icon-refresh" aria-hidden="true"></i><span>Application Update</span></a>@endif
                    @if(in_array('settings',(array)session('admin_permissions',[])))<a class="admin-menu-link {{ $active('system-monitor*') }}" href="{{ url('/system-monitor') }}"><i class="icon-warning-sign" aria-hidden="true"></i><span>Errors &amp; Security</span></a>@endif
                    @if(in_array('settings',(array)session('admin_permissions',[])))<a class="admin-menu-link {{ $active('integrations*') }}" href="{{ url('/integrations') }}"><i class="icon-exchange" aria-hidden="true"></i><span>API &amp; Integrations</span></a>@endif
                </div>
            </section>
            <p class="admin-menu-empty" data-menu-empty>No matching tools found.</p>
        </nav>
    </div>
</aside>
<script>
document.addEventListener('DOMContentLoaded',function(){
    var sidebar=document.getElementById('sidebar-left');if(!sidebar)return;
    var groups=[].slice.call(sidebar.querySelectorAll('[data-menu-group]')),search=sidebar.querySelector('[data-menu-search]'),clear=sidebar.querySelector('[data-menu-search-clear]'),empty=sidebar.querySelector('[data-menu-empty]'),collapse=sidebar.querySelector('[data-menu-collapse]');
    function openGroup(group,remember){groups.forEach(function(item){var open=item===group;item.classList.toggle('is-open',open);item.querySelector('[data-menu-toggle]').setAttribute('aria-expanded',open?'true':'false')});if(remember&&group)try{localStorage.setItem('admin-menu-group',group.getAttribute('data-menu-group'))}catch(e){}}
    groups.forEach(function(group){group.querySelector('[data-menu-toggle]').addEventListener('click',function(){var wasOpen=group.classList.contains('is-open');if(wasOpen){group.classList.remove('is-open');this.setAttribute('aria-expanded','false')}else openGroup(group,true)})});
    var activeGroup=sidebar.querySelector('.admin-menu-group.is-open'),remembered='';try{remembered=localStorage.getItem('admin-menu-group')||''}catch(e){}if(activeGroup)openGroup(activeGroup,false);else if(remembered){var saved=sidebar.querySelector('[data-menu-group="'+remembered+'"]');if(saved)openGroup(saved,false)}
    function filterMenu(){var query=(search.value||'').trim().toLowerCase(),matches=0;groups.forEach(function(group){var links=[].slice.call(group.querySelectorAll('.admin-menu-link')),groupMatches=0;links.forEach(function(link){var match=!query||link.textContent.toLowerCase().indexOf(query)>-1;link.style.display=match?'grid':'none';if(match)groupMatches++});group.style.display=(!query||groupMatches)?'block':'none';if(query&&groupMatches){group.classList.add('is-open');group.querySelector('[data-menu-toggle]').setAttribute('aria-expanded','true');matches+=groupMatches}});if(!query){var current=sidebar.querySelector('.admin-menu-group .admin-menu-link.is-active'),restore=current?current.closest('[data-menu-group]'):null;if(!restore&&remembered)restore=sidebar.querySelector('[data-menu-group="'+remembered+'"]');if(restore)openGroup(restore,false)}empty.style.display=query&&!matches?'block':'none';clear.style.display=query?'block':'none'}
    search.addEventListener('input',filterMenu);clear.addEventListener('click',function(){search.value='';filterMenu();search.focus()});
    function setCollapsed(value){document.body.classList.toggle('admin-sidebar-collapsed',value);collapse.setAttribute('aria-label',value?'Expand navigation':'Collapse navigation');collapse.setAttribute('title',value?'Expand navigation':'Collapse navigation');var icon=collapse.querySelector('i');icon.className=value?'icon-chevron-right':'icon-chevron-left';try{localStorage.setItem('admin-sidebar-collapsed',value?'1':'0')}catch(e){}}
    var collapsed=false;try{collapsed=localStorage.getItem('admin-sidebar-collapsed')==='1'}catch(e){}setCollapsed(collapsed);collapse.addEventListener('click',function(){setCollapsed(!document.body.classList.contains('admin-sidebar-collapsed'))});
    var topbar=document.querySelector('.admin-topbar');
    function syncTopbarHeight(){if(topbar)document.documentElement.style.setProperty('--admin-topbar-h',topbar.offsetHeight+'px')}
    syncTopbarHeight();window.addEventListener('resize',syncTopbarHeight);
    var navToggle=document.querySelector('.admin-topbar .btn-navbar'),navPanel=sidebar.querySelector('.sidebar-nav.nav-collapse');
    if(navToggle&&navPanel){
        var syncMobileToggle=function(){
            var isMobile=window.innerWidth<768;
            var open=navPanel.classList.contains('in');
            navToggle.setAttribute('aria-expanded',open?'true':'false');
            navPanel.style.height=open?'auto':'';
            if(isMobile&&!open){
                navPanel.inert=true;
                navPanel.setAttribute('aria-hidden','true');
            }else{
                navPanel.inert=false;
                navPanel.removeAttribute('aria-hidden');
            }
        };
        navToggle.addEventListener('click',function(){
            navPanel.classList.toggle('in');
            syncMobileToggle();
        });
        window.addEventListener('resize',syncMobileToggle);
        syncMobileToggle();
    }
});
</script>
