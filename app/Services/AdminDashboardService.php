<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDashboardService
{
    private const EXCLUDED_ANALYTICS_PATHS = [
        '/sitemap.xml',
        '/robots.txt',
        '/favicon.ico',
    ];

    /**
     * Per-request cache of table existence checks to keep dashboard queries resilient.
     *
     * @var array<string, bool>
     */
    private $tableCache = [];

    /**
     * Build the role-scoped dashboard payload for the active admin session and selected period.
     */
    public function build(Request $request, array $permissions): array
    {
        $period = $this->resolvePeriod($request->query('period'));
        $capabilities = $this->resolveCapabilities($permissions);

        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        $traffic = $this->trafficStats($period, $today, $yesterday);
        $catalog = $this->catalogAndInventoryStats($capabilities);
        $sales = $this->salesAndOrderStats($period, $capabilities, $today);
        $operations = $this->operationalQueues($capabilities);

        $periodUnique = (int) $traffic['period_unique'];
        $periodOrderCount = (int) $sales['period_orders_raw'];
        $conversionRate = $periodUnique > 0
            ? round(($periodOrderCount / $periodUnique) * 100, 2)
            : 0.0;

        $stats = array_merge($traffic, $catalog, $sales['stats'], $operations, [
            'conversion_rate' => $conversionRate,
        ]);

        return [
            'period' => $period,
            'capabilities' => $capabilities,
            'stats' => $stats,
            'orderPipeline' => $sales['pipeline'],
            'salesTrend' => $sales['trend'],
            'trafficTrend' => $this->trafficTrend($period),
            'popularPages' => $this->popularPages(),
            'currentVisitors' => $this->currentVisitors(),
            'recentOrders' => $sales['recent_orders'],
            'topProducts' => $sales['top_products'],
            'lowStockProducts' => $this->lowStockProducts($capabilities),
            'expiringLots' => $this->expiringLots($capabilities, $today),
            'recentCustomers' => $this->recentCustomers(),
            'attentionItems' => $this->attentionItems($capabilities, $stats),
            'quickActions' => $this->quickActions($capabilities),
            'systemHealth' => $this->systemHealthSummary($capabilities, $stats),
            'recentActivity' => $this->recentAdminActivity($capabilities),
        ];
    }

    /**
     * Normalize the requested period filter into current, comparison, and trend date windows.
     */
    public function resolvePeriod(?string $requested): array
    {
        $now = Carbon::now();
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();

        $options = [
            'today' => 'Today',
            '7d' => 'Last 7 days',
            '30d' => 'Last 30 days',
            'month' => 'This month',
        ];

        $key = array_key_exists((string) $requested, $options) ? (string) $requested : '7d';

        if ($key === 'today') {
            $start = $todayStart->copy();
            $prevStart = $todayStart->copy()->subDay();
            $prevEnd = $prevStart->copy()->endOfDay();
            $trendStart = $todayStart->copy()->subDays(6);
            $compareLabel = 'vs yesterday';
        } elseif ($key === '30d') {
            $start = $todayStart->copy()->subDays(29);
            $prevStart = $todayStart->copy()->subDays(59);
            $prevEnd = $todayStart->copy()->subDays(30)->endOfDay();
            $trendStart = $start->copy();
            $compareLabel = 'vs prior 30d';
        } elseif ($key === 'month') {
            $start = $now->copy()->startOfMonth()->startOfDay();
            $daysElapsed = max(1, (int) $start->copy()->startOfDay()->diffInDays($todayStart) + 1);
            $prevStart = $start->copy()->subMonthNoOverflow()->startOfDay();
            $prevEnd = $prevStart->copy()->addDays($daysElapsed - 1)->endOfDay();
            $prevMonthEnd = $prevStart->copy()->endOfMonth();
            if ($prevEnd->gt($prevMonthEnd)) {
                $prevEnd = $prevMonthEnd;
            }
            $trendStart = $daysElapsed < 7 ? $todayStart->copy()->subDays(6) : $start->copy();
            $compareLabel = 'vs last month';
        } else {
            $start = $todayStart->copy()->subDays(6);
            $prevStart = $todayStart->copy()->subDays(13);
            $prevEnd = $todayStart->copy()->subDays(7)->endOfDay();
            $trendStart = $start->copy();
            $compareLabel = 'vs prior 7d';
        }

        return [
            'key' => $key,
            'label' => $options[$key],
            'options' => $options,
            'start' => $start,
            'end' => $todayEnd,
            'prev_start' => $prevStart,
            'prev_end' => $prevEnd,
            'trend_start' => $trendStart,
            'trend_end' => $todayEnd,
            'compare_label' => $compareLabel,
        ];
    }

    private function resolveCapabilities(array $permissions): array
    {
        $has = function (string $permission) use ($permissions): bool {
            return in_array($permission, $permissions, true);
        };

        return [
            'reports' => $has('reports'),
            'orders' => $has('orders'),
            'inventory' => $has('inventory'),
            'catalog' => $has('catalog'),
            'customers' => $has('customers'),
            'marketing' => $has('marketing'),
            'settings' => $has('settings'),
            'staff' => $has('staff'),
        ];
    }

    private function trafficStats(array $period, Carbon $today, Carbon $yesterday): array
    {
        $hasVisits = $this->hasTable('page_visits');
        $hasSessions = $this->hasTable('visitor_sessions');
        $hasUsers = $this->hasTable('users');

        $totalVisits = $hasVisits ? (int) DB::table('page_visits')->count() : 0;
        $todayVisits = $hasVisits ? (int) DB::table('page_visits')->whereDate('visited_at', $today->toDateString())->count() : 0;
        $periodVisits = $hasVisits ? (int) DB::table('page_visits')->whereBetween('visited_at', [$period['start'], $period['end']])->count() : 0;
        $prevVisits = $hasVisits ? (int) DB::table('page_visits')->whereBetween('visited_at', [$period['prev_start'], $period['prev_end']])->count() : 0;

        if ($period['key'] === 'today' && $hasVisits) {
            $yesterdayVisits = (int) DB::table('page_visits')->whereDate('visited_at', $yesterday->toDateString())->count();
            $visitChange = $this->percentDelta($todayVisits, $yesterdayVisits);
        } else {
            $visitChange = $this->percentDelta($periodVisits, $prevVisits);
        }

        $uniqueVisitors = $hasSessions ? (int) DB::table('visitor_sessions')->count() : 0;
        $activeVisitors = $hasSessions ? (int) DB::table('visitor_sessions')->where('last_seen_at', '>=', Carbon::now()->subMinutes(5))->count() : 0;
        $todayUnique = $hasSessions ? (int) DB::table('visitor_sessions')->whereDate('last_seen_at', $today->toDateString())->count() : 0;
        $periodUnique = $hasVisits
            ? (int) DB::table('page_visits')->whereBetween('visited_at', [$period['start'], $period['end']])->distinct('visitor_session_id')->count('visitor_session_id')
            : 0;
        if ($periodUnique === 0 && $hasSessions) {
            $periodUnique = (int) DB::table('visitor_sessions')->whereBetween('last_seen_at', [$period['start'], $period['end']])->count();
        }

        $customers = $hasUsers ? (int) DB::table('users')->count() : 0;
        $todayCustomers = $hasUsers ? (int) DB::table('users')->whereDate('created_at', $today->toDateString())->count() : 0;
        $periodCustomers = $hasUsers ? (int) DB::table('users')->whereBetween('created_at', [$period['start'], $period['end']])->count() : 0;

        return [
            'total_visits' => $totalVisits,
            'today_visits' => $todayVisits,
            'period_visits' => $periodVisits,
            'prev_visits' => $prevVisits,
            'visit_change' => $visitChange,
            'unique_visitors' => $uniqueVisitors,
            'active_visitors' => $activeVisitors,
            'today_unique' => $todayUnique,
            'period_unique' => $periodUnique,
            'customers' => $customers,
            'today_customers' => $todayCustomers,
            'period_customers' => $periodCustomers,
        ];
    }

    private function catalogAndInventoryStats(array $capabilities): array
    {
        $hasProduct = $this->hasTable('product');
        $canStock = $capabilities['inventory'] || $capabilities['catalog'];

        $publishedProducts = $hasProduct
            ? (int) DB::table('product')->whereNull('deleted_at')->where('publication_status', 1)->count()
            : 0;
        $unpublishedProducts = $hasProduct
            ? (int) DB::table('product')->whereNull('deleted_at')->where('publication_status', 0)->count()
            : 0;

        $lowStock = 0;
        $outOfStock = 0;
        $lowOnlyStock = 0;
        if ($canStock && $hasProduct) {
            $tracked = DB::table('product')->whereNull('deleted_at')->where('stock_tracking', 1);
            $lowStock = (int) (clone $tracked)->where('stock_quantity', '<=', 5)->count();
            $outOfStock = (int) (clone $tracked)->where('stock_quantity', '<=', 0)->count();
            $lowOnlyStock = max(0, $lowStock - $outOfStock);
        }

        return [
            'products' => $publishedProducts,
            'unpublished_products' => $unpublishedProducts,
            'low_stock' => $lowStock,
            'out_of_stock' => $outOfStock,
            'low_only_stock' => $lowOnlyStock,
        ];
    }

    private function salesAndOrderStats(array $period, array $capabilities, Carbon $today): array
    {
        $hasOrders = $this->hasTable('orders');
        $hasOrderItems = $this->hasTable('order_items');
        $canOrders = $capabilities['orders'] || $capabilities['reports'];
        $canReports = $capabilities['reports'];

        $periodOrdersRaw = $hasOrders
            ? (int) DB::table('orders')->whereBetween('created_at', [$period['start'], $period['end']])->where('status', '<>', 'cancelled')->count()
            : 0;

        $baseStats = [
            'orders' => 0,
            'pending_orders' => 0,
            'today_orders' => 0,
            'period_orders' => 0,
            'prev_orders' => 0,
            'order_change' => 0.0,
            'average_order' => 0.0,
            'revenue' => 0.0,
            'today_revenue' => 0.0,
            'period_gross_revenue' => 0.0,
            'period_net_sales' => 0.0,
            'period_discounts' => 0.0,
            'period_refunds' => 0.0,
            'period_recovered_cost' => 0.0,
            'period_net_after_refunds' => 0.0,
            'period_profit_before_refunds' => 0.0,
            'period_profit_after_refunds' => 0.0,
            'prev_net_after_refunds' => 0.0,
            'revenue_change' => 0.0,
            'profit_margin' => 0.0,
        ];

        $pipeline = [];
        $recentOrders = collect();
        $topProducts = collect();
        $trend = collect();

        if (!$hasOrders || !$canOrders) {
            return [
                'period_orders_raw' => $periodOrdersRaw,
                'stats' => $baseStats,
                'pipeline' => $pipeline,
                'recent_orders' => $recentOrders,
                'top_products' => $topProducts,
                'trend' => $trend,
            ];
        }

        $prevOrders = (int) DB::table('orders')
            ->whereBetween('created_at', [$period['prev_start'], $period['prev_end']])
            ->where('status', '<>', 'cancelled')
            ->count();

        $baseStats['orders'] = (int) DB::table('orders')->count();
        $baseStats['pending_orders'] = (int) DB::table('orders')->whereIn('status', ['pending', 'confirmed', 'processing'])->count();
        $baseStats['today_orders'] = (int) DB::table('orders')->whereDate('created_at', $today->toDateString())->count();
        $baseStats['period_orders'] = $periodOrdersRaw;
        $baseStats['prev_orders'] = $prevOrders;
        $baseStats['order_change'] = $this->percentDelta($periodOrdersRaw, $prevOrders);

        $statusRows = DB::table('orders')
            ->whereBetween('created_at', [$period['start'], $period['end']])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        foreach (['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'] as $statusKey) {
            $pipeline[] = [
                'status' => $statusKey,
                'label' => ucfirst($statusKey),
                'count' => (int) ($statusRows[$statusKey] ?? 0),
                'url' => url('/manage-orders?status=' . $statusKey),
            ];
        }

        if ($capabilities['orders']) {
            $recentOrders = DB::table('orders')->latest()->limit(8)->get();
        }

        if ($hasOrderItems) {
            $topSelect = ['i.product_name', DB::raw('SUM(i.quantity) as units')];
            if ($canReports) {
                $topSelect[] = DB::raw('SUM(i.subtotal) as sales');
                if ($this->hasColumn('order_items', 'profit')) {
                    $topSelect[] = DB::raw('SUM(i.profit) as profit');
                }
            }

            $topProducts = DB::table('order_items as i')
                ->join('orders as o', 'o.id', '=', 'i.order_id')
                ->whereBetween('o.created_at', [$period['start'], $period['end']])
                ->where('o.status', '<>', 'cancelled')
                ->select($topSelect)
                ->groupBy('i.product_name')
                ->orderByDesc('units')
                ->limit(6)
                ->get();
        }

        if ($canReports) {
            $hasDiscount = $this->hasColumn('orders', 'discount');
            $netExpr = $hasDiscount ? 'COALESCE(SUM(subtotal - discount), 0)' : 'COALESCE(SUM(subtotal), 0)';

            $periodSummary = DB::table('orders')
                ->whereBetween('created_at', [$period['start'], $period['end']])
                ->where('status', '<>', 'cancelled')
                ->selectRaw($netExpr . ' as net_sales, COALESCE(SUM(total), 0) as gross_total, COALESCE(AVG(total), 0) as average_order')
                ->first();

            $discounts = $hasDiscount
                ? (float) DB::table('orders')->whereBetween('created_at', [$period['start'], $period['end']])->where('status', '<>', 'cancelled')->sum('discount')
                : 0.0;

            $grossProfitBeforeRefunds = ($hasOrderItems && $this->hasColumn('order_items', 'profit'))
                ? (float) DB::table('order_items as i')
                    ->join('orders as o', 'o.id', '=', 'i.order_id')
                    ->whereBetween('o.created_at', [$period['start'], $period['end']])
                    ->where('o.status', '<>', 'cancelled')
                    ->sum('i.profit') - $discounts
                : 0.0;

            $refundsData = $this->refundMetrics($period['start'], $period['end']);
            $prevRefundsData = $this->refundMetrics($period['prev_start'], $period['prev_end']);

            $prevNetSales = (float) DB::table('orders')
                ->whereBetween('created_at', [$period['prev_start'], $period['prev_end']])
                ->where('status', '<>', 'cancelled')
                ->selectRaw($netExpr . ' as net_sales')
                ->value('net_sales');

            $netAfterRefunds = (float) $periodSummary->net_sales - $refundsData['refunds'];
            $prevNetAfterRefunds = $prevNetSales - $prevRefundsData['refunds'];
            $profitAfterRefunds = $grossProfitBeforeRefunds - $refundsData['refunds'] + $refundsData['recovered_cost'];

            $baseStats['revenue'] = (float) DB::table('orders')->where('status', '<>', 'cancelled')->sum('total');
            $baseStats['today_revenue'] = (float) DB::table('orders')->whereDate('created_at', $today->toDateString())->where('status', '<>', 'cancelled')->sum('total');
            $baseStats['average_order'] = (float) $periodSummary->average_order;
            $baseStats['period_gross_revenue'] = (float) $periodSummary->gross_total;
            $baseStats['period_net_sales'] = (float) $periodSummary->net_sales;
            $baseStats['period_discounts'] = $discounts;
            $baseStats['period_refunds'] = $refundsData['refunds'];
            $baseStats['period_recovered_cost'] = $refundsData['recovered_cost'];
            $baseStats['period_net_after_refunds'] = $netAfterRefunds;
            $baseStats['period_profit_before_refunds'] = $grossProfitBeforeRefunds;
            $baseStats['period_profit_after_refunds'] = $profitAfterRefunds;
            $baseStats['prev_net_after_refunds'] = $prevNetAfterRefunds;
            $baseStats['revenue_change'] = $this->percentDelta($netAfterRefunds, $prevNetAfterRefunds);
            $baseStats['profit_margin'] = $netAfterRefunds > 0
                ? round(($profitAfterRefunds / $netAfterRefunds) * 100, 1)
                : 0.0;

            $trend = $this->salesTrend($period, $netExpr);
        }

        return [
            'period_orders_raw' => $periodOrdersRaw,
            'stats' => $baseStats,
            'pipeline' => $pipeline,
            'recent_orders' => $recentOrders,
            'top_products' => $topProducts,
            'trend' => $trend,
        ];
    }

    private function refundMetrics($start, $end): array
    {
        if (!$this->hasTable('refunds')) {
            return ['refunds' => 0.0, 'recovered_cost' => 0.0];
        }

        $refundTotal = (float) DB::table('refunds')
            ->where('status', 'completed')
            ->whereBetween('refunded_at', [$start, $end])
            ->sum('amount');

        $recoveredCost = 0.0;
        if (
            $this->hasTable('order_returns')
            && $this->hasTable('order_return_items')
            && $this->hasTable('order_items')
            && $this->hasColumn('order_items', 'unit_purchase_price')
        ) {
            $recoveredCost = (float) DB::table('refunds as r')
                ->join('order_returns as returns', 'returns.id', '=', 'r.order_return_id')
                ->join('order_return_items as ri', 'ri.order_return_id', '=', 'returns.id')
                ->join('order_items as i', 'i.id', '=', 'ri.order_item_id')
                ->where('r.status', 'completed')
                ->whereBetween('r.refunded_at', [$start, $end])
                ->where('ri.restock', 1)
                ->whereNotNull('ri.inventory_restored_at')
                ->sum(DB::raw('i.unit_purchase_price * ri.quantity'));
        }

        return ['refunds' => $refundTotal, 'recovered_cost' => $recoveredCost];
    }

    private function operationalQueues(array $capabilities): array
    {
        $support = ($capabilities['customers'] && $this->hasTable('support_requests'))
            ? (int) DB::table('support_requests')->whereIn('status', ['new', 'in_progress'])->count()
            : 0;

        $feedback = 0;
        if ($capabilities['customers']) {
            if ($this->hasTable('product_reviews')) {
                $feedback += (int) DB::table('product_reviews')->where('is_approved', 0)->count();
            }
            if ($this->hasTable('product_questions')) {
                $feedback += (int) DB::table('product_questions')->where('is_approved', 0)->count();
            }
        }

        $openClaims = ($capabilities['customers'] && $this->hasTable('service_claims'))
            ? (int) DB::table('service_claims')->whereNotIn('status', ['completed', 'rejected'])->count()
            : 0;

        $pendingPayments = (($capabilities['orders'] || $capabilities['settings']) && $this->hasTable('payment_transactions'))
            ? (int) DB::table('payment_transactions')->whereIn('status', ['pending', 'awaiting_verification'])->count()
            : 0;

        $openReturns = 0;
        $requestedReturns = 0;
        if ($capabilities['orders'] && $this->hasTable('order_returns')) {
            $openReturns = (int) DB::table('order_returns')->whereIn('status', ['requested', 'approved', 'received'])->count();
            $requestedReturns = (int) DB::table('order_returns')->where('status', 'requested')->count();
        }

        $stockAlerts = (($capabilities['inventory'] || $capabilities['customers']) && $this->hasTable('stock_alerts'))
            ? (int) DB::table('stock_alerts')->where('status', 'waiting')->count()
            : 0;

        $openPurchaseOrders = ($capabilities['inventory'] && $this->hasTable('purchase_orders'))
            ? (int) DB::table('purchase_orders')->whereIn('status', ['draft', 'ordered', 'partial'])->count()
            : 0;

        $expiringLotsCount = 0;
        if (($capabilities['inventory'] || $capabilities['catalog']) && $this->hasTable('product_lots') && $this->hasTable('product')) {
            $cutoff = Carbon::today()->addDays(30)->toDateString();
            $expiringLotsCount = (int) DB::table('product_lots as l')
                ->join('product as p', 'p.id', '=', 'l.product_id')
                ->whereNull('p.deleted_at')
                ->where('l.quantity', '>', 0)
                ->whereNotNull('l.expires_at')
                ->whereDate('l.expires_at', '<=', $cutoff)
                ->count();
        }

        $abandonedCount = 0;
        $abandonedValue = 0.0;
        $activeCoupons = 0;
        $activeCampaigns = 0;
        if ($capabilities['marketing']) {
            if ($this->hasTable('abandoned_carts')) {
                $abandonedQuery = DB::table('abandoned_carts')->where('status', 'active');
                $abandonedCount = (int) (clone $abandonedQuery)->count();
                $abandonedValue = (float) (clone $abandonedQuery)->sum('subtotal');
            }
            if ($this->hasTable('coupons')) {
                $activeCoupons = (int) DB::table('coupons')->where('is_active', 1)->count();
            }
            if ($this->hasTable('marketing_campaigns')) {
                $activeCampaigns = (int) DB::table('marketing_campaigns')->whereIn('status', ['prepared', 'sending', 'sent'])->count();
            }
        }

        $openErrors = 0;
        $security24h = 0;
        $failedTasks7d = 0;
        if ($capabilities['settings']) {
            if ($this->hasTable('system_events')) {
                $openErrors = (int) DB::table('system_events')->where('event_type', 'application_error')->whereNull('resolved_at')->count();
                $security24h = (int) DB::table('system_events')->where('event_type', 'admin_security')->where('last_occurred_at', '>=', Carbon::now()->subDay())->count();
            }
            if ($this->hasTable('scheduled_task_runs')) {
                $failedTasks7d = (int) DB::table('scheduled_task_runs')->where('status', 'failed')->where('started_at', '>=', Carbon::now()->subDays(7))->count();
            }
        }

        return [
            'support' => $support,
            'feedback' => $feedback,
            'open_claims' => $openClaims,
            'pending_payments' => $pendingPayments,
            'open_returns' => $openReturns,
            'requested_returns' => $requestedReturns,
            'stock_alerts' => $stockAlerts,
            'open_purchase_orders' => $openPurchaseOrders,
            'expiring_lots' => $expiringLotsCount,
            'abandoned_carts_count' => $abandonedCount,
            'abandoned_carts_value' => $abandonedValue,
            'active_coupons' => $activeCoupons,
            'active_campaigns' => $activeCampaigns,
            'open_errors' => $openErrors,
            'security_24h' => $security24h,
            'failed_tasks_7d' => $failedTasks7d,
        ];
    }

    private function trafficTrend(array $period)
    {
        $rowsByDate = [];
        if ($this->hasTable('page_visits')) {
            $rows = DB::table('page_visits')
                ->whereBetween('visited_at', [$period['trend_start'], $period['trend_end']])
                ->selectRaw('DATE(visited_at) as visit_date, COUNT(*) as visits, COUNT(DISTINCT visitor_session_id) as visitors')
                ->groupBy(DB::raw('DATE(visited_at)'))
                ->orderBy('visit_date')
                ->get();

            foreach ($rows as $row) {
                $rowsByDate[(string) $row->visit_date] = $row;
            }
        }

        return $this->fillDailySeries($period['trend_start'], $period['trend_end'], function (Carbon $day) use ($rowsByDate) {
            $key = $day->toDateString();
            $match = $rowsByDate[$key] ?? null;
            return (object) [
                'visit_date' => $key,
                'short_label' => $day->format('D'),
                'axis_label' => $day->format('M j'),
                'visits' => $match ? (int) $match->visits : 0,
                'visitors' => $match ? (int) $match->visitors : 0,
            ];
        });
    }

    private function salesTrend(array $period, string $netExpr)
    {
        $rowsByDate = [];
        if ($this->hasTable('orders')) {
            $rows = DB::table('orders')
                ->whereBetween('created_at', [$period['trend_start'], $period['trend_end']])
                ->where('status', '<>', 'cancelled')
                ->selectRaw('DATE(created_at) as sale_date, COUNT(*) as orders_count, ' . $netExpr . ' as net_sales')
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('sale_date')
                ->get();

            foreach ($rows as $row) {
                $rowsByDate[(string) $row->sale_date] = $row;
            }
        }

        return $this->fillDailySeries($period['trend_start'], $period['trend_end'], function (Carbon $day) use ($rowsByDate) {
            $key = $day->toDateString();
            $match = $rowsByDate[$key] ?? null;
            return (object) [
                'sale_date' => $key,
                'short_label' => $day->format('D'),
                'axis_label' => $day->format('M j'),
                'orders_count' => $match ? (int) $match->orders_count : 0,
                'net_sales' => $match ? (float) $match->net_sales : 0.0,
            ];
        });
    }

    private function fillDailySeries(Carbon $start, Carbon $end, callable $mapper)
    {
        $series = collect();
        $cursor = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();

        while ($cursor->lte($endDay)) {
            $series->push($mapper($cursor));
            $cursor->addDay();
        }

        return $series;
    }

    private function popularPages()
    {
        if (!$this->hasTable('page_visits')) {
            return collect();
        }

        return DB::table('page_visits')
            ->whereNotIn('path', self::EXCLUDED_ANALYTICS_PATHS)
            ->where('path', 'not like', '%.xml')
            ->select('path', DB::raw('COUNT(*) as visits'), DB::raw('COUNT(DISTINCT visitor_session_id) as visitors'))
            ->groupBy('path')
            ->orderByDesc('visits')
            ->limit(8)
            ->get();
    }

    private function currentVisitors()
    {
        if (!$this->hasTable('visitor_sessions')) {
            return collect();
        }

        return DB::table('visitor_sessions')
            ->where('last_seen_at', '>=', Carbon::now()->subMinutes(5))
            ->latest('last_seen_at')
            ->limit(8)
            ->get();
    }

    private function lowStockProducts(array $capabilities)
    {
        if (!($capabilities['inventory'] || $capabilities['catalog']) || !$this->hasTable('product')) {
            return collect();
        }

        return DB::table('product')
            ->whereNull('deleted_at')
            ->where('stock_tracking', 1)
            ->where('stock_quantity', '<=', 5)
            ->select('id', 'product_name', 'sku', 'stock_quantity', 'product_condition')
            ->orderBy('stock_quantity')
            ->orderBy('product_name')
            ->limit(8)
            ->get();
    }

    private function expiringLots(array $capabilities, Carbon $today)
    {
        if (!($capabilities['inventory'] || $capabilities['catalog']) || !$this->hasTable('product_lots') || !$this->hasTable('product')) {
            return collect();
        }

        $cutoff = $today->copy()->addDays(30)->toDateString();

        return DB::table('product_lots as l')
            ->join('product as p', 'p.id', '=', 'l.product_id')
            ->whereNull('p.deleted_at')
            ->where('l.quantity', '>', 0)
            ->whereNotNull('l.expires_at')
            ->whereDate('l.expires_at', '<=', $cutoff)
            ->select('l.id', 'l.product_id', 'p.product_name', 'l.lot_number', 'l.expires_at', 'l.quantity')
            ->orderBy('l.expires_at')
            ->limit(5)
            ->get();
    }

    private function recentCustomers()
    {
        if (!$this->hasTable('users')) {
            return collect();
        }

        return DB::table('users')
            ->select('id', 'name', 'email', 'created_at')
            ->latest()
            ->limit(6)
            ->get();
    }

    private function attentionItems(array $capabilities, array $stats): array
    {
        $items = [];

        if ($capabilities['orders']) {
            $items[] = [
                'key' => 'pending_orders',
                'label' => 'Orders awaiting fulfillment',
                'count' => (int) $stats['pending_orders'],
                'meta' => 'Pending, confirmed & processing',
                'url' => url('/manage-orders?status=pending'),
                'tone' => $stats['pending_orders'] > 0 ? 'warn' : 'ok',
            ];
            $items[] = [
                'key' => 'open_returns',
                'label' => 'Return & refund queue',
                'count' => (int) $stats['open_returns'],
                'meta' => $stats['requested_returns'] . ' awaiting review',
                'url' => url('/returns?status=requested'),
                'tone' => $stats['requested_returns'] > 0 ? 'urgent' : ($stats['open_returns'] > 0 ? 'warn' : 'ok'),
            ];
        }

        if ($capabilities['orders'] || $capabilities['settings']) {
            $items[] = [
                'key' => 'pending_payments',
                'label' => 'Manual payments to verify',
                'count' => (int) $stats['pending_payments'],
                'meta' => 'Mobile banking & bank transfer proofs',
                'url' => url('/payment-methods'),
                'tone' => $stats['pending_payments'] > 0 ? 'urgent' : 'ok',
            ];
        }

        if ($capabilities['inventory'] || $capabilities['catalog']) {
            $items[] = [
                'key' => 'low_stock',
                'label' => 'Low & out-of-stock SKUs',
                'count' => (int) $stats['low_stock'],
                'meta' => $stats['out_of_stock'] . ' out of stock · ' . $stats['low_only_stock'] . ' low',
                'url' => url('/inventory?filter=' . ($stats['out_of_stock'] > 0 ? 'out' : 'low')),
                'tone' => $stats['out_of_stock'] > 0 ? 'urgent' : ($stats['low_stock'] > 0 ? 'warn' : 'ok'),
            ];
        }

        if ($capabilities['inventory']) {
            $items[] = [
                'key' => 'open_purchase_orders',
                'label' => 'Open purchase orders',
                'count' => (int) $stats['open_purchase_orders'],
                'meta' => 'Draft, ordered & partial receipts',
                'url' => url('/purchasing'),
                'tone' => $stats['open_purchase_orders'] > 0 ? 'info' : 'ok',
            ];
        }

        if ($capabilities['customers']) {
            $items[] = [
                'key' => 'customer_care',
                'label' => 'Support, reviews & Q&A backlog',
                'count' => (int) ($stats['support'] + $stats['feedback']),
                'meta' => $stats['support'] . ' tickets · ' . $stats['feedback'] . ' reviews/questions',
                'url' => url('/customer-inbox'),
                'tone' => ($stats['support'] + $stats['feedback']) > 0 ? 'warn' : 'ok',
            ];
            $items[] = [
                'key' => 'service_claims',
                'label' => 'Open warranty & RMA claims',
                'count' => (int) $stats['open_claims'],
                'meta' => 'Active service & repair requests',
                'url' => url('/service-claims'),
                'tone' => $stats['open_claims'] > 0 ? 'warn' : 'ok',
            ];
        }

        if ($capabilities['marketing']) {
            $items[] = [
                'key' => 'abandoned_carts',
                'label' => 'Recoverable abandoned carts',
                'count' => (int) $stats['abandoned_carts_count'],
                'meta' => '৳' . number_format((float) $stats['abandoned_carts_value']) . ' potential recovery',
                'url' => url('/abandoned-carts?status=active'),
                'tone' => $stats['abandoned_carts_count'] > 0 ? 'info' : 'ok',
            ];
        }

        if ($capabilities['inventory'] || $capabilities['customers']) {
            $items[] = [
                'key' => 'stock_alerts',
                'label' => 'Customer restock requests',
                'count' => (int) $stats['stock_alerts'],
                'meta' => 'Waiting back-in-stock subscribers',
                'url' => url('/stock-alerts?status=waiting'),
                'tone' => $stats['stock_alerts'] > 0 ? 'info' : 'ok',
            ];
        }

        if ($capabilities['settings']) {
            $items[] = [
                'key' => 'open_errors',
                'label' => 'Unresolved system errors',
                'count' => (int) $stats['open_errors'],
                'meta' => $stats['security_24h'] . ' security alerts (24h)',
                'url' => url('/system-monitor?status=open'),
                'tone' => $stats['open_errors'] > 0 ? 'urgent' : 'ok',
            ];
        }

        return $items;
    }

    private function quickActions(array $capabilities): array
    {
        $catalog = [
            ['permission' => 'catalog', 'label' => 'Add product', 'icon' => 'icon-plus', 'url' => url('/add-product')],
            ['permission' => 'orders', 'label' => 'Manage orders', 'icon' => 'icon-file-alt', 'url' => url('/manage-orders')],
            ['permission' => 'inventory', 'label' => 'Update inventory', 'icon' => 'icon-tasks', 'url' => url('/inventory')],
            ['permission' => 'inventory', 'label' => 'Purchase orders', 'icon' => 'icon-truck', 'url' => url('/purchasing')],
            ['permission' => 'customers', 'label' => 'Customer inbox', 'icon' => 'icon-comments', 'url' => url('/customer-inbox')],
            ['permission' => 'reports', 'label' => 'Sales reports', 'icon' => 'icon-bar-chart', 'url' => url('/sales-reports')],
            ['permission' => 'marketing', 'label' => 'Cart recovery', 'icon' => 'icon-repeat', 'url' => url('/abandoned-carts')],
            ['permission' => 'settings', 'label' => 'Website settings', 'icon' => 'icon-cogs', 'url' => url('/site-customization')],
        ];

        $allowed = [];
        foreach ($catalog as $action) {
            if (!empty($capabilities[$action['permission']])) {
                $allowed[] = $action;
            }
        }

        return $allowed;
    }

    private function systemHealthSummary(array $capabilities, array $stats): ?array
    {
        if (!$capabilities['settings']) {
            return null;
        }

        try {
            DB::select('SELECT 1');
            $dbOk = true;
            $dbText = 'Connected';
        } catch (\Throwable $e) {
            $dbOk = false;
            $dbText = 'Connection error';
        }

        $storageOk = is_writable(storage_path('app'))
            && is_writable(storage_path('framework'))
            && is_writable(storage_path('logs'));

        $lastBackup = null;
        if ($this->hasTable('system_backups')) {
            $lastBackup = DB::table('system_backups')->latest()->first();
        }

        return [
            'db_ok' => $dbOk,
            'db_message' => $dbText,
            'storage_ok' => $storageOk,
            'storage_message' => $storageOk ? 'Writable' : 'Check permissions',
            'php_version' => PHP_VERSION,
            'php_ok' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'environment' => config('app.env') . ' · debug ' . (config('app.debug') ? 'ON' : 'off'),
            'env_ok' => config('app.env') === 'production' && !config('app.debug'),
            'open_errors' => (int) $stats['open_errors'],
            'security_24h' => (int) $stats['security_24h'],
            'failed_tasks_7d' => (int) $stats['failed_tasks_7d'],
            'last_backup' => $lastBackup,
        ];
    }

    private function recentAdminActivity(array $capabilities)
    {
        if (!$capabilities['staff'] || !$this->hasTable('admin_activity_logs')) {
            return collect();
        }

        return DB::table('admin_activity_logs')
            ->select('admin_name', 'action', 'method', 'path', 'created_at')
            ->latest('created_at')
            ->limit(6)
            ->get();
    }

    private function percentDelta(float $current, float $previous): float
    {
        if ($previous == 0.0) {
            return $current > 0.0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function hasTable(string $table): bool
    {
        if (!array_key_exists($table, $this->tableCache)) {
            $this->tableCache[$table] = Schema::hasTable($table);
        }

        return $this->tableCache[$table];
    }

    private function hasColumn(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (!array_key_exists($key, $this->tableCache)) {
            $this->tableCache[$key] = $this->hasTable($table) && Schema::hasColumn($table, $column);
        }

        return $this->tableCache[$key];
    }
}
