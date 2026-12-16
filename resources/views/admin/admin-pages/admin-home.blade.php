@extends('admin.admin-master')

@push('admin_styles')
@php $dashCssPath = public_path('asset/expert-admin/css/admin-dashboard.css'); @endphp
<link href="{{ asset('asset/expert-admin/css/admin-dashboard.css') }}@if(file_exists($dashCssPath))?v={{ filemtime($dashCssPath) }}@endif" rel="stylesheet">
@endpush

@section('admin_main_content')
<div id="content" class="span10 db-page">
    <ul class="breadcrumb">
        <li><i class="icon-home"></i> Admin <i class="icon-angle-right"></i></li>
        <li>Dashboard</li>
    </ul>

    <header class="db-hero">
        <div class="db-hero-copy">
            <div class="db-hero-kicker">
                <span class="db-role-pill"><i class="icon-shield"></i> {{ session('admin_role', 'Administrator') }}</span>
                @if(!empty($developmentModeActive))
                    <a class="db-mode-pill" href="{{ url('/site-customization#development-mode') }}"><i class="icon-warning-sign"></i> Development Mode Active</a>
                @endif
            </div>
            <h1>Good {{ date('H') < 12 ? 'morning' : (date('H') < 18 ? 'afternoon' : 'evening') }}, {{ session('admin_display_name', session('admin_name')) }}</h1>
            <p>Store performance and operational queues for {{ $brandName }} ({{ $period['label'] }}).</p>
        </div>

        <div class="db-hero-controls">
            <div class="db-live">
                <span class="db-live-dot" aria-hidden="true"></span>
                <span>{{ $stats['active_visitors'] }} {{ $stats['active_visitors'] == 1 ? 'visitor' : 'visitors' }} online now</span>
            </div>
            <nav class="db-period-bar" aria-label="Dashboard reporting period">
                @foreach($period['options'] as $periodKey => $periodLabel)
                    <a class="db-period-tab {{ $period['key'] === $periodKey ? 'is-active' : '' }}" href="{{ route('admin.dashboard', ['period' => $periodKey]) }}">{{ $periodLabel }}</a>
                @endforeach
            </nav>
        </div>
    </header>

    {{-- Executive KPI Grid --}}
    <section class="db-kpi-grid" aria-label="Key performance metrics">
        @if($capabilities['reports'])
            <a class="db-card db-card--teal" href="{{ url('/sales-reports') }}">
                <div class="db-card-top">
                    <div class="db-card-icon"><i class="icon-bar-chart"></i></div>
                    <span class="db-badge {{ $stats['revenue_change'] >= 0 ? 'db-badge--up' : 'db-badge--down' }}">
                        {{ $stats['revenue_change'] >= 0 ? '+' : '' }}{{ number_format($stats['revenue_change'], 1) }}% {{ $period['compare_label'] }}
                    </span>
                </div>
                <div>
                    <strong class="db-card-value">৳{{ number_format($stats['period_net_after_refunds']) }}</strong>
                    <span class="db-card-label">Net revenue ({{ $period['label'] }})</span>
                    <small class="db-card-sub">Today ৳{{ number_format($stats['today_revenue']) }} · Refunds -৳{{ number_format($stats['period_refunds']) }}</small>
                </div>
            </a>

            <a class="db-card db-card--emerald" href="{{ url('/sales-reports') }}">
                <div class="db-card-top">
                    <div class="db-card-icon"><i class="icon-money"></i></div>
                    <span class="db-badge {{ $stats['period_profit_after_refunds'] >= 0 ? 'db-badge--up' : 'db-badge--down' }}">
                        {{ number_format($stats['profit_margin'], 1) }}% margin
                    </span>
                </div>
                <div>
                    <strong class="db-card-value">৳{{ number_format($stats['period_profit_after_refunds']) }}</strong>
                    <span class="db-card-label">Estimated net profit</span>
                    <small class="db-card-sub">Discounts ৳{{ number_format($stats['period_discounts']) }} · Lifetime ৳{{ number_format($stats['revenue']) }}</small>
                </div>
            </a>
        @endif

        @if($capabilities['orders'])
            <a class="db-card db-card--amber" href="{{ url('/manage-orders') }}">
                <div class="db-card-top">
                    <div class="db-card-icon"><i class="icon-shopping-cart"></i></div>
                    <span class="db-badge {{ $stats['pending_orders'] > 0 ? 'db-badge--warn' : 'db-badge--neutral' }}">
                        {{ number_format($stats['pending_orders']) }} awaiting action
                    </span>
                </div>
                <div>
                    <strong class="db-card-value">{{ number_format($stats['period_orders']) }}</strong>
                    <span class="db-card-label">Orders ({{ $period['label'] }})</span>
                    <small class="db-card-sub">
                        {{ $stats['today_orders'] }} today · AOV ৳{{ number_format($stats['average_order']) }} · {{ number_format($stats['orders']) }} total
                    </small>
                </div>
            </a>
        @endif

        <div class="db-card db-card--blue">
            <div class="db-card-top">
                <div class="db-card-icon"><i class="icon-eye-open"></i></div>
                <span class="db-badge {{ $stats['visit_change'] >= 0 ? 'db-badge--up' : 'db-badge--down' }}">
                    {{ $stats['visit_change'] >= 0 ? '+' : '' }}{{ number_format($stats['visit_change'], 1) }}% visits
                </span>
            </div>
            <div>
                <strong class="db-card-value">{{ number_format($stats['period_unique']) }}</strong>
                <span class="db-card-label">Unique visitors ({{ $period['label'] }})</span>
                <small class="db-card-sub">{{ number_format($stats['period_visits']) }} visits · {{ number_format($stats['conversion_rate'], 2) }}% conversion</small>
            </div>
        </div>

        @if($capabilities['inventory'] || $capabilities['catalog'])
            <a class="db-card {{ $stats['out_of_stock'] > 0 ? 'db-card--rose' : 'db-card--amber' }}" href="{{ url('/inventory?filter='.($stats['out_of_stock'] > 0 ? 'out' : 'low')) }}">
                <div class="db-card-top">
                    <div class="db-card-icon"><i class="icon-warning-sign"></i></div>
                    <span class="db-badge {{ $stats['out_of_stock'] > 0 ? 'db-badge--urgent' : ($stats['low_stock'] > 0 ? 'db-badge--warn' : 'db-badge--up') }}">
                        {{ $stats['out_of_stock'] > 0 ? $stats['out_of_stock'].' out of stock' : ($stats['low_stock'] > 0 ? 'Restock needed' : 'Healthy stock') }}
                    </span>
                </div>
                <div>
                    <strong class="db-card-value">{{ number_format($stats['low_stock']) }}</strong>
                    <span class="db-card-label">Low &amp; out-of-stock SKUs</span>
                    <small class="db-card-sub">{{ number_format($stats['products']) }} live products · {{ number_format($stats['unpublished_products']) }} drafts</small>
                </div>
            </a>
        @else
            <div class="db-card db-card--violet">
                <div class="db-card-top">
                    <div class="db-card-icon"><i class="icon-shopping-cart"></i></div>
                    <span class="db-badge db-badge--info">{{ number_format($stats['unpublished_products']) }} drafts</span>
                </div>
                <div>
                    <strong class="db-card-value">{{ number_format($stats['products']) }}</strong>
                    <span class="db-card-label">Published catalog products</span>
                    <small class="db-card-sub">{{ number_format($stats['total_visits']) }} lifetime page views</small>
                </div>
            </div>
        @endif

        @if($capabilities['customers'])
            <a class="db-card db-card--violet" href="{{ url('/customer-inbox') }}">
                <div class="db-card-top">
                    <div class="db-card-icon"><i class="icon-comments"></i></div>
                    <span class="db-badge {{ ($stats['support'] + $stats['feedback'] + $stats['open_claims']) > 0 ? 'db-badge--warn' : 'db-badge--neutral' }}">
                        {{ number_format($stats['open_claims']) }} RMA claims
                    </span>
                </div>
                <div>
                    <strong class="db-card-value">{{ number_format($stats['support'] + $stats['feedback']) }}</strong>
                    <span class="db-card-label">Customer care queue</span>
                    <small class="db-card-sub">{{ $stats['support'] }} support · {{ $stats['feedback'] }} reviews/Q&amp;A</small>
                </div>
            </a>
        @endif

        @if($capabilities['marketing'])
            <a class="db-card db-card--blue" href="{{ url('/abandoned-carts?status=active') }}">
                <div class="db-card-top">
                    <div class="db-card-icon"><i class="icon-repeat"></i></div>
                    <span class="db-badge db-badge--info">{{ number_format($stats['active_coupons']) }} coupons live</span>
                </div>
                <div>
                    <strong class="db-card-value">{{ number_format($stats['abandoned_carts_count']) }}</strong>
                    <span class="db-card-label">Active abandoned carts</span>
                    <small class="db-card-sub">৳{{ number_format($stats['abandoned_carts_value']) }} recoverable · {{ number_format($stats['active_campaigns']) }} campaigns</small>
                </div>
            </a>
        @endif

        <div class="db-card db-card--emerald">
            <div class="db-card-top">
                <div class="db-card-icon"><i class="icon-user"></i></div>
                <span class="db-badge db-badge--up">+{{ number_format($stats['period_customers']) }} in period</span>
            </div>
            <div>
                <strong class="db-card-value">{{ number_format($stats['customers']) }}</strong>
                <span class="db-card-label">Registered customers</span>
                <small class="db-card-sub">+{{ number_format($stats['today_customers']) }} registered today</small>
            </div>
        </div>
    </section>

    {{-- Analytics Charts Row --}}
    <section class="{{ $capabilities['reports'] ? 'db-grid-2' : 'db-grid-single' }}" aria-label="Trend charts">
        @if($capabilities['reports'])
            @php
                $salesCount = $salesTrend->count();
                $maxSales = max(100.0, (float) $salesTrend->max('net_sales'));
                $maxOrdersTrend = max(1, (int) $salesTrend->max('orders_count'));
                $svgW = 640; $svgH = 205; $padL = 56; $padR = 16; $padT = 18; $padB = 34;
                $plotW = $svgW - $padL - $padR;
                $plotH = $svgH - $padT - $padB;
                $slotW = $salesCount > 0 ? ($plotW / $salesCount) : $plotW;
                $barW = max(6, min(26, $slotW * 0.56));
                $orderPoints = [];
                $labelStep = $salesCount > 14 ? 5 : ($salesCount > 9 ? 2 : 1);
            @endphp
            <article class="db-panel">
                <div class="db-panel-head">
                    <div class="db-panel-title-wrap">
                        <h2><i class="icon-bar-chart"></i> Net sales &amp; orders trend</h2>
                    </div>
                    <a class="db-panel-link" href="{{ url('/sales-reports') }}">Full report</a>
                </div>
                <div class="db-panel-body">
                    <div class="db-chart-legend">
                        <span class="db-legend-item"><i class="db-legend-swatch db-legend-swatch--teal"></i> Net sales (৳)</span>
                        <span class="db-legend-item"><i class="db-legend-swatch db-legend-swatch--amber"></i> Orders</span>
                    </div>
                    <div class="db-svg-wrap">
                        <svg class="db-svg-chart" viewBox="0 0 {{ $svgW }} {{ $svgH }}" role="img" aria-label="Daily net sales and orders chart">
                            @foreach([0, 0.5, 1] as $tick)
                                @php
                                    $gy = round($padT + $plotH * (1 - $tick), 1);
                                    $tickVal = round($maxSales * $tick);
                                @endphp
                                <line class="db-chart-gridline" x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $svgW - $padR }}" y2="{{ $gy }}"></line>
                                <text class="db-chart-axis-text" x="{{ $padL - 8 }}" y="{{ $gy + 4 }}" text-anchor="end">৳{{ $tickVal >= 1000 ? number_format($tickVal / 1000, 1).'k' : number_format($tickVal) }}</text>
                            @endforeach

                            @foreach($salesTrend as $idx => $point)
                                @php
                                    $cx = $padL + ($idx + 0.5) * $slotW;
                                    $barH = $point->net_sales > 0 ? max(4, round(($point->net_sales / $maxSales) * $plotH, 1)) : 2;
                                    $bx = round($cx - ($barW / 2), 1);
                                    $by = round($padT + $plotH - $barH, 1);
                                    $oy = round($padT + $plotH - (($point->orders_count / $maxOrdersTrend) * $plotH), 1);
                                    $orderPoints[] = round($cx, 1).','.$oy;
                                    $showTick = ($idx % $labelStep === 0) || ($idx === $salesCount - 1);
                                @endphp
                                <rect x="{{ $bx }}" y="{{ $by }}" width="{{ round($barW, 1) }}" height="{{ $barH }}" rx="3" fill="{{ $point->net_sales > 0 ? '#126b87' : '#d8e3ec' }}">
                                    <title>{{ $point->axis_label }}: ৳{{ number_format($point->net_sales) }} ({{ $point->orders_count }} orders)</title>
                                </rect>
                                @if($showTick)
                                    <text class="db-chart-axis-text" x="{{ round($cx, 1) }}" y="{{ $svgH - 10 }}" text-anchor="middle">{{ $salesCount <= 7 ? $point->short_label : $point->axis_label }}</text>
                                @endif
                            @endforeach

                            @if(count($orderPoints) > 1)
                                <polyline fill="none" stroke="#f5821f" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round" points="{{ implode(' ', $orderPoints) }}"></polyline>
                            @endif
                            @foreach($salesTrend as $idx => $point)
                                @php
                                    $cx = round($padL + ($idx + 0.5) * $slotW, 1);
                                    $oy = round($padT + $plotH - (($point->orders_count / $maxOrdersTrend) * $plotH), 1);
                                @endphp
                                <circle cx="{{ $cx }}" cy="{{ $oy }}" r="3.2" fill="#f5821f" stroke="#ffffff" stroke-width="1.2">
                                    <title>{{ $point->axis_label }}: {{ $point->orders_count }} orders</title>
                                </circle>
                            @endforeach
                        </svg>
                    </div>
                    <div class="db-chart-footer">
                        <span>Window gross total: <strong>৳{{ number_format($stats['period_gross_revenue']) }}</strong></span>
                        <span>Period orders: <strong>{{ number_format($stats['period_orders']) }}</strong></span>
                    </div>
                </div>
            </article>
        @endif

        @php
            $tCount = $trafficTrend->count();
            $maxTraffic = max(2, (int) $trafficTrend->max('visits'));
            $tW = 640; $tH = 205; $tPadL = 46; $tPadR = 16; $tPadT = 18; $tPadB = 34;
            $tPlotW = $tW - $tPadL - $tPadR;
            $tPlotH = $tH - $tPadT - $tPadB;
            $tSlotW = $tCount > 0 ? ($tPlotW / $tCount) : $tPlotW;
            $vBarW = max(4, min(18, $tSlotW * 0.34));
            $uBarW = max(3, min(14, $tSlotW * 0.24));
            $tStep = $tCount > 14 ? 5 : ($tCount > 9 ? 2 : 1);
        @endphp
        <article class="db-panel">
            <div class="db-panel-head">
                <div class="db-panel-title-wrap">
                    <h2><i class="icon-signal"></i> Storefront traffic</h2>
                </div>
                <span class="db-panel-meta">{{ $tCount }}-day daily breakdown</span>
            </div>
            <div class="db-panel-body">
                <div class="db-chart-legend">
                    <span class="db-legend-item"><i class="db-legend-swatch db-legend-swatch--teal"></i> Page visits</span>
                    <span class="db-legend-item"><i class="db-legend-swatch db-legend-swatch--amber"></i> Unique visitors</span>
                </div>
                <div class="db-svg-wrap">
                    <svg class="db-svg-chart" viewBox="0 0 {{ $tW }} {{ $tH }}" role="img" aria-label="Daily storefront page visits and unique visitors">
                        @foreach([0, 0.5, 1] as $tick)
                            @php
                                $gy = round($tPadT + $tPlotH * (1 - $tick), 1);
                                $tickVal = (int) round($maxTraffic * $tick);
                            @endphp
                            <line class="db-chart-gridline" x1="{{ $tPadL }}" y1="{{ $gy }}" x2="{{ $tW - $tPadR }}" y2="{{ $gy }}"></line>
                            <text class="db-chart-axis-text" x="{{ $tPadL - 8 }}" y="{{ $gy + 4 }}" text-anchor="end">{{ number_format($tickVal) }}</text>
                        @endforeach

                        @foreach($trafficTrend as $idx => $day)
                            @php
                                $cx = $tPadL + ($idx + 0.5) * $tSlotW;
                                $vh = $day->visits > 0 ? max(4, round(($day->visits / $maxTraffic) * $tPlotH, 1)) : 2;
                                $uh = $day->visitors > 0 ? max(4, round(($day->visitors / $maxTraffic) * $tPlotH, 1)) : 2;
                                $vx = round($cx - $vBarW - 1, 1);
                                $ux = round($cx + 1, 1);
                                $vy = round($tPadT + $tPlotH - $vh, 1);
                                $uy = round($tPadT + $tPlotH - $uh, 1);
                                $showTick = ($idx % $tStep === 0) || ($idx === $tCount - 1);
                            @endphp
                            <rect x="{{ $vx }}" y="{{ $vy }}" width="{{ round($vBarW, 1) }}" height="{{ $vh }}" rx="3" fill="{{ $day->visits > 0 ? '#126b87' : '#d8e3ec' }}">
                                <title>{{ $day->axis_label }}: {{ $day->visits }} visits</title>
                            </rect>
                            <rect x="{{ $ux }}" y="{{ $uy }}" width="{{ round($uBarW, 1) }}" height="{{ $uh }}" rx="3" fill="{{ $day->visitors > 0 ? '#f5821f' : '#e8edf2' }}">
                                <title>{{ $day->axis_label }}: {{ $day->visitors }} unique visitors</title>
                            </rect>
                            @if($showTick)
                                <text class="db-chart-axis-text" x="{{ round($cx, 1) }}" y="{{ $tH - 10 }}" text-anchor="middle">{{ $tCount <= 7 ? $day->short_label : $day->axis_label }}</text>
                            @endif
                        @endforeach
                    </svg>
                </div>
                <div class="db-chart-footer">
                    <span>Today: <strong>{{ number_format($stats['today_visits']) }} visits</strong> ({{ number_format($stats['today_unique']) }} unique)</span>
                    <span>Lifetime: <strong>{{ number_format($stats['total_visits']) }}</strong> visits</span>
                </div>
            </div>
        </article>
    </section>

    {{-- Order Pipeline & Action Queue --}}
    @if($capabilities['orders'] || !empty($attentionItems))
        <section class="{{ ($capabilities['orders'] && !empty($attentionItems)) ? 'db-grid-2' : 'db-grid-single' }}" aria-label="Operational pipelines and action queue">
            @if($capabilities['orders'])
                <article class="db-panel">
                    <div class="db-panel-head">
                        <div class="db-panel-title-wrap">
                            <h2><i class="icon-tasks"></i> Order pipeline</h2>
                            <span class="db-panel-meta">{{ $period['label'] }}</span>
                        </div>
                        <a class="db-panel-link" href="{{ url('/manage-orders') }}">Manage orders</a>
                    </div>
                    <div class="db-panel-body">
                        <div class="db-pipeline-grid">
                            @foreach($orderPipeline as $pipe)
                                <a class="db-pipe-card" href="{{ $pipe['url'] }}">
                                    <strong>{{ number_format($pipe['count']) }}</strong>
                                    <span>{{ $pipe['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                        @if($stats['pending_payments'] > 0)
                            <div class="db-payment-callout">
                                <span>{{ $stats['pending_payments'] }} manual MFS / bank payment proof{{ $stats['pending_payments'] == 1 ? '' : 's' }} waiting for verification.</span>
                                <a href="{{ url('/payment-methods') }}">Verify payments</a>
                            </div>
                        @endif
                    </div>
                </article>
            @endif

            @if(!empty($attentionItems))
                <article class="db-panel">
                    <div class="db-panel-head">
                        <div class="db-panel-title-wrap">
                            <h2><i class="icon-bell"></i> Action queue</h2>
                        </div>
                        <span class="db-panel-meta">Role-scoped priorities</span>
                    </div>
                    <div class="db-panel-body">
                        <div class="db-queue-list">
                            @foreach($attentionItems as $item)
                                @php
                                    $badgeTone = 'db-badge--neutral';
                                    if ($item['tone'] === 'urgent') $badgeTone = 'db-badge--urgent';
                                    elseif ($item['tone'] === 'warn') $badgeTone = 'db-badge--warn';
                                    elseif ($item['tone'] === 'info') $badgeTone = 'db-badge--info';
                                    elseif ($item['count'] === 0) $badgeTone = 'db-badge--up';
                                @endphp
                                <a class="db-queue-item" href="{{ $item['url'] }}">
                                    <div class="db-queue-info">
                                        <strong>{{ $item['label'] }}</strong>
                                        <small>{{ $item['meta'] }}</small>
                                    </div>
                                    <span class="db-badge {{ $badgeTone }}">{{ number_format($item['count']) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </article>
            @endif
        </section>
    @endif

    {{-- Recent Orders & Low Stock Products --}}
    @if($capabilities['orders'] || $capabilities['inventory'] || $capabilities['catalog'])
        <section class="{{ ($capabilities['orders'] && ($capabilities['inventory'] || $capabilities['catalog'])) ? 'db-grid-split' : 'db-grid-single' }}" aria-label="Orders and inventory watchlist">
            @if($capabilities['orders'])
                <article class="db-panel">
                    <div class="db-panel-head">
                        <div class="db-panel-title-wrap">
                            <h2><i class="icon-shopping-cart"></i> Recent orders</h2>
                        </div>
                        <a class="db-panel-link" href="{{ url('/manage-orders') }}">View all orders</a>
                    </div>
                    <div class="db-panel-body db-panel-body--flush">
                        @if($recentOrders->isEmpty())
                            <div class="db-empty">No orders have been placed yet.</div>
                        @else
                            <div class="db-table-wrap">
                                <table class="db-table">
                                    <thead>
                                        <tr>
                                            <th>Order</th>
                                            <th>Customer</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th>Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($recentOrders as $order)
                                            @php $statusClass = 'db-status--'.strtolower((string) $order->status); @endphp
                                            <tr>
                                                <td><a href="{{ url('/manage-orders/'.$order->id) }}">{{ $order->order_number }}</a></td>
                                                <td>{{ $order->customer_name }}</td>
                                                <td>৳{{ number_format($order->total) }}</td>
                                                <td><span class="db-status {{ $statusClass }}">{{ ucfirst($order->status) }}</span></td>
                                                <td>{{ date('M j, g:i A', strtotime($order->created_at)) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </article>
            @endif

            @if($capabilities['inventory'] || $capabilities['catalog'])
                <article class="db-panel">
                    <div class="db-panel-head">
                        <div class="db-panel-title-wrap">
                            <h2><i class="icon-warning-sign"></i> Low &amp; out-of-stock products</h2>
                        </div>
                        <a class="db-panel-link" href="{{ url('/inventory?filter=low') }}">Manage stock</a>
                    </div>
                    <div class="db-panel-body db-panel-body--flush">
                        @if($expiringLots->isNotEmpty())
                            <div class="db-lot-banner">
                                <strong>Batch expiry alert:</strong> {{ $stats['expiring_lots'] }} active product lot{{ $stats['expiring_lots'] == 1 ? '' : 's' }} expire within 30 days (next: {{ $expiringLots->first()->product_name }} · {{ $expiringLots->first()->expires_at }}).
                            </div>
                        @endif
                        @if($lowStockProducts->isEmpty())
                            <div class="db-empty">All stock-tracked products currently have healthy stock (&gt; 5 units).</div>
                        @else
                            <div class="db-table-wrap">
                                <table class="db-table">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>SKU</th>
                                            <th>Stock</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($lowStockProducts as $item)
                                            <tr>
                                                <td><strong>{{ $item->product_name }}</strong></td>
                                                <td>{{ $item->sku ?: '—' }}</td>
                                                <td>
                                                    <span class="db-badge {{ (int) $item->stock_quantity <= 0 ? 'db-badge--urgent' : 'db-badge--warn' }}">
                                                        {{ (int) $item->stock_quantity <= 0 ? 'Out (0)' : (int) $item->stock_quantity.' left' }}
                                                    </span>
                                                </td>
                                                <td><a href="{{ url('/edit-product/'.$item->id) }}">Edit</a></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </article>
            @endif
        </section>
    @endif

    {{-- Top Products & Popular Pages --}}
    <section class="{{ ($capabilities['orders'] || $capabilities['reports']) ? 'db-grid-2' : 'db-grid-single' }}" aria-label="Product performance and popular storefront pages">
        @if($capabilities['orders'] || $capabilities['reports'])
            <article class="db-panel">
                <div class="db-panel-head">
                    <div class="db-panel-title-wrap">
                        <h2><i class="icon-trophy"></i> Top-selling products</h2>
                        <span class="db-panel-meta">{{ $period['label'] }}</span>
                    </div>
                    @if($capabilities['reports'])
                        <a class="db-panel-link" href="{{ url('/sales-reports') }}">Sales report</a>
                    @endif
                </div>
                <div class="db-panel-body db-panel-body--flush">
                    @if($topProducts->isEmpty())
                        <div class="db-empty">No product sales recorded in this period.</div>
                    @else
                        <div class="db-table-wrap">
                            <table class="db-table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Units</th>
                                        @if($capabilities['reports'])
                                            <th>Sales</th>
                                            <th>Profit</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($topProducts as $product)
                                        <tr>
                                            <td><strong>{{ $product->product_name }}</strong></td>
                                            <td>{{ number_format($product->units) }}</td>
                                            @if($capabilities['reports'])
                                                <td>৳{{ number_format($product->sales ?? 0) }}</td>
                                                <td>৳{{ number_format($product->profit ?? 0) }}</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </article>
        @endif

        <article class="db-panel">
            <div class="db-panel-head">
                <div class="db-panel-title-wrap">
                    <h2><i class="icon-link"></i> Popular storefront pages</h2>
                </div>
                <span class="db-panel-meta">Storefront pages only</span>
            </div>
            <div class="db-panel-body db-panel-body--flush">
                @if($popularPages->isEmpty())
                    <div class="db-empty">Popular storefront pages will appear after customer visits are recorded.</div>
                @else
                    <div class="db-table-wrap">
                        <table class="db-table">
                            <thead>
                                <tr>
                                    <th>Page</th>
                                    <th>Visits</th>
                                    <th>People</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($popularPages as $page)
                                    <tr>
                                        <td><span class="db-path" title="{{ $page->path }}">{{ $page->path }}</span></td>
                                        <td>{{ number_format($page->visits) }}</td>
                                        <td>{{ number_format($page->visitors) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </article>
    </section>

    {{-- Live Visitors & New Customers --}}
    <section class="db-grid-2" aria-label="Live storefront activity and customer registrations">
        <article class="db-panel">
            <div class="db-panel-head">
                <div class="db-panel-title-wrap">
                    <h2><i class="icon-globe"></i> Visitors online now</h2>
                </div>
                <span class="db-panel-meta">Last 5 minutes</span>
            </div>
            <div class="db-panel-body">
                @forelse($currentVisitors as $visitor)
                    <div class="db-visitor">
                        <span class="db-visitor-dot" aria-hidden="true"></span>
                        <div>
                            <strong>{{ $visitor->current_path }}</strong>
                            <small>{{ $visitor->pageviews }} pageviews in this visit</small>
                        </div>
                        <small>{{ date('g:i A', strtotime($visitor->last_seen_at)) }}</small>
                    </div>
                @empty
                    <div class="db-empty">No storefront visitors are active right now.</div>
                @endforelse
            </div>
        </article>

        <article class="db-panel">
            <div class="db-panel-head">
                <div class="db-panel-title-wrap">
                    <h2><i class="icon-user"></i> New customers</h2>
                </div>
                <span class="db-panel-meta">Latest registrations</span>
            </div>
            <div class="db-panel-body db-panel-body--flush">
                @if($recentCustomers->isEmpty())
                    <div class="db-empty">No registered customers yet.</div>
                @else
                    <div class="db-table-wrap">
                        <table class="db-table">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentCustomers as $customer)
                                    <tr>
                                        <td><strong>{{ $customer->name }}</strong><br><small>{{ $customer->email }}</small></td>
                                        <td>{{ date('M j, Y', strtotime($customer->created_at)) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </article>
    </section>

    {{-- Quick Actions (Role-Filtered) --}}
    @if(!empty($quickActions))
        <section class="db-panel" style="margin-bottom: 18px;" aria-label="Role quick actions">
            <div class="db-panel-head">
                <div class="db-panel-title-wrap">
                    <h2><i class="icon-bolt"></i> Quick actions</h2>
                </div>
                <span class="db-panel-meta">Available for your role</span>
            </div>
            <div class="db-panel-body">
                <div class="db-actions-grid">
                    @foreach($quickActions as $action)
                        <a class="db-action" href="{{ $action['url'] }}">
                            <i class="{{ $action['icon'] }}"></i>
                            <span>{{ $action['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- System & Governance Strip (Settings / Staff Permissions Only) --}}
    @if($systemHealth || $capabilities['staff'])
        <section class="{{ ($systemHealth && $capabilities['staff']) ? 'db-grid-2' : 'db-grid-single' }}" aria-label="System health and administration audit">
            @if($systemHealth)
                <article class="db-panel">
                    <div class="db-panel-head">
                        <div class="db-panel-title-wrap">
                            <h2><i class="icon-stethoscope"></i> System health &amp; security</h2>
                        </div>
                        <a class="db-panel-link" href="{{ url('/system-health') }}">Health &amp; backups</a>
                    </div>
                    <div class="db-panel-body">
                        <div class="db-health-grid">
                            <div class="db-health-chip">
                                <span>Database</span>
                                <strong>{{ $systemHealth['db_message'] }}</strong>
                            </div>
                            <div class="db-health-chip">
                                <span>Storage</span>
                                <strong>{{ $systemHealth['storage_message'] }}</strong>
                            </div>
                            <div class="db-health-chip">
                                <span>Runtime</span>
                                <strong>PHP {{ $systemHealth['php_version'] }}</strong>
                            </div>
                            <div class="db-health-chip">
                                <span>Environment</span>
                                <strong>{{ $systemHealth['environment'] }}</strong>
                            </div>
                        </div>
                        <div class="db-chart-footer">
                            <span>
                                Latest backup:
                                <strong>
                                    @if($systemHealth['last_backup'])
                                        {{ ucfirst($systemHealth['last_backup']->status) }} ({{ date('M j, Y', strtotime($systemHealth['last_backup']->created_at)) }})
                                    @else
                                        None created yet
                                    @endif
                                </strong>
                            </span>
                            <a class="db-panel-link" href="{{ url('/system-monitor') }}">
                                {{ $systemHealth['open_errors'] }} open errors · {{ $systemHealth['security_24h'] }} security (24h)
                            </a>
                        </div>
                    </div>
                </article>
            @endif

            @if($capabilities['staff'])
                <article class="db-panel">
                    <div class="db-panel-head">
                        <div class="db-panel-title-wrap">
                            <h2><i class="icon-list-alt"></i> Recent staff activity</h2>
                        </div>
                        <a class="db-panel-link" href="{{ url('/admin-activity') }}">Audit log</a>
                    </div>
                    <div class="db-panel-body db-panel-body--flush">
                        @if($recentActivity->isEmpty())
                            <div class="db-empty">No administrator audit logs recorded yet.</div>
                        @else
                            <div class="db-table-wrap">
                                <table class="db-table">
                                    <thead>
                                        <tr>
                                            <th>Admin</th>
                                            <th>Action</th>
                                            <th>When</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($recentActivity as $entry)
                                            <tr>
                                                <td><strong>{{ $entry->admin_name ?: 'System' }}</strong></td>
                                                <td>{{ $entry->action }}</td>
                                                <td>{{ date('M j, g:i A', strtotime($entry->created_at)) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </article>
            @endif
        </section>
    @endif
</div>
@endsection
