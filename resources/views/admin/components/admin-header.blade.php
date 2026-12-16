<div class="navbar admin-topbar">
    <div class="navbar-inner">
        <div class="container-fluid admin-topbar-inner">
            <button type="button" class="btn btn-navbar" data-admin-nav-toggle aria-controls="admin-sidebar-drawer" aria-label="Toggle admin navigation" aria-expanded="false">
                <span class="icon-bar"></span><span class="icon-bar"></span><span class="icon-bar"></span>
            </button>
            <a class="brand admin-brand" href="{{ route('admin.dashboard') }}">@if($hasCustomBrandLogo)<img class="admin-brand-logo" src="{{ asset($brandLogo) }}" alt="{{ $brandName }} logo">@endif<span>{{ $brandName }} Admin</span></a>
            <div class="nav-no-collapse header-nav">
                <ul class="nav pull-right admin-header-actions">
                    @if(!empty($developmentModeActive))<li><a class="btn btn-warning admin-dev-pill" href="{{ url('/site-customization#development-mode') }}" title="Public storefront is hidden"><i class="halflings-icon white warning-sign" aria-hidden="true"></i> <strong>Development Mode Active</strong></a></li>@endif
                    <li class="admin-storefront-link"><a class="btn btn-success" href="{{ url('/') }}" target="_blank" rel="noopener noreferrer" title="{{ !empty($developmentModeActive) ? 'Preview the storefront as an administrator' : 'Open the public storefront' }}" aria-label="{{ !empty($developmentModeActive) ? 'Preview Storefront' : 'View Storefront' }}"><i class="halflings-icon white share-alt" aria-hidden="true"></i> <strong>{{ !empty($developmentModeActive) ? 'Preview Storefront' : 'View Storefront' }}</strong></a></li>
                    <li class="hidden-phone"><a class="btn" href="{{ url('/admin-notifications') }}" title="Unread notifications" aria-label="Unread notifications: {{ $adminHeaderCounts['notifications'] }}"><i class="halflings-icon white bell" aria-hidden="true"></i>@if($adminHeaderCounts['notifications'])<span class="badge badge-important">{{ $adminHeaderCounts['notifications'] }}</span>@endif</a></li>
                    <li class="hidden-phone">
                        <a class="btn" href="{{ url('/inventory?filter=low') }}" title="Inventory alerts" aria-label="Inventory alerts: {{ $adminHeaderCounts['inventory'] }}">
                            <i class="halflings-icon white warning-sign" aria-hidden="true"></i>@if($adminHeaderCounts['inventory'])<span class="badge badge-important">{{ $adminHeaderCounts['inventory'] }}</span>@endif
                        </a>
                    </li>
                    <li class="hidden-phone">
                        <a class="btn" href="{{ url('/manage-orders?status=pending') }}" title="Orders requiring action" aria-label="Orders requiring action: {{ $adminHeaderCounts['orders'] }}">
                            <i class="halflings-icon white tasks" aria-hidden="true"></i>@if($adminHeaderCounts['orders'])<span class="badge badge-warning">{{ $adminHeaderCounts['orders'] }}</span>@endif
                        </a>
                    </li>
                    <li class="hidden-phone">
                        <a class="btn" href="{{ url('/customer-inbox') }}" title="Customer inbox" aria-label="Customer inbox: {{ $adminHeaderCounts['messages'] }}">
                            <i class="halflings-icon white envelope" aria-hidden="true"></i>@if($adminHeaderCounts['messages'])<span class="badge badge-info">{{ $adminHeaderCounts['messages'] }}</span>@endif
                        </a>
                    </li>
                    <li class="hidden-phone"><a class="btn" href="{{ url('/site-customization') }}" title="Website settings" aria-label="Website settings"><i class="halflings-icon white wrench" aria-hidden="true"></i></a></li>
                    <li class="dropdown admin-user-dropdown">
                        <a class="btn dropdown-toggle" data-toggle="dropdown" href="#" aria-label="Administrator menu"><i class="halflings-icon white user" aria-hidden="true"></i> <span>{{ session('admin_display_name', session('admin_name')) }}</span> <span class="caret" aria-hidden="true"></span></a>
                        <ul class="dropdown-menu">
                            <li class="dropdown-menu-title"><span>Administrator</span></li>
                            <li><a href="{{ route('admin.dashboard') }}"><i class="halflings-icon home" aria-hidden="true"></i> Dashboard</a></li>
                            <li><form method="post" action="{{ route('admin.logout') }}" style="margin:0">{{ csrf_field() }}<button type="submit" style="border:0;background:transparent;width:100%;text-align:left;padding:8px 15px"><i class="halflings-icon off" aria-hidden="true"></i> Logout</button></form></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
