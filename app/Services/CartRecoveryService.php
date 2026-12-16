<?php

namespace App\Services;

use App\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class CartRecoveryService
{
    public const DEFAULT_IDLE_MINUTES = 30;

    public const FILTER_STATUSES = ['all', 'active', 'ready', 'reminded', 'recovered', 'converted', 'cleared'];

    /**
     * Per-request cache of schema checks.
     *
     * @var array<string, bool>
     */
    private $schemaCache = [];

    /**
     * Capture or refresh the shopper's active cart, marking cleared carts safely without faking conversion.
     */
    public function capture(Request $request): void
    {
        $cart = (array) $request->session()->get('cart', []);
        $userId = auth()->id();
        $email = $userId ? strtolower(trim((string) auth()->user()->email)) : $this->normalizedEmail($request->session()->get('cart_email'));
        $id = $request->session()->get('abandoned_cart_id');

        if (empty($cart)) {
            if ($id) {
                $existing = DB::table('abandoned_carts')->where('id', $id)->first();
                if ($existing && $existing->status !== 'converted') {
                    DB::table('abandoned_carts')->where('id', $id)->update([
                        'status' => 'cleared',
                        'updated_at' => now(),
                    ]);
                }
                $request->session()->forget('abandoned_cart_id');
            }

            return;
        }

        $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');
        $subtotal = collect($cart)->sum(function ($qty, $productId) use ($products) {
            if (! $products->has($productId)) {
                return 0;
            }
            return $this->sellingPriceFor($products[$productId]) * max(1, (int) $qty);
        });

        $existing = $id ? DB::table('abandoned_carts')->where('id', $id)->first() : null;
        $nextStatus = ($existing && $existing->status === 'recovered') ? 'recovered' : 'active';
        $data = [
            'user_id' => $userId ?: ($existing ? $existing->user_id : null),
            'email' => $email ?: ($existing ? $existing->email : null),
            'items' => json_encode($cart),
            'subtotal' => $subtotal,
            'status' => $nextStatus,
            'last_activity_at' => now(),
            'updated_at' => now(),
        ];

        // Never overwrite an order-converted cart row when the same session starts shopping again.
        if ($existing && $existing->status !== 'converted') {
            DB::table('abandoned_carts')->where('id', $id)->update($data);

            return;
        }

        $data['recovery_token'] = bin2hex(random_bytes(24));
        $data['email_status'] = 'pending';
        $data['created_at'] = now();
        $newId = DB::table('abandoned_carts')->insertGetId($data);
        $request->session()->put('abandoned_cart_id', $newId);
    }

    /**
     * Persist a recovery email captured from the cart page or checkout attempt.
     */
    public function captureEmail(Request $request, string $rawEmail): void
    {
        $email = $this->normalizedEmail($rawEmail);
        if (! $email) {
            return;
        }

        $request->session()->put('cart_email', $email);

        if (! empty((array) $request->session()->get('cart', []))) {
            $this->capture($request);

            return;
        }

        $id = $request->session()->get('abandoned_cart_id');
        if ($id) {
            DB::table('abandoned_carts')
                ->where('id', $id)
                ->whereIn('status', ['active', 'reminded', 'recovered'])
                ->update([
                    'email' => $email,
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Mark the tracked session cart as converted strictly when checkout places an order.
     */
    public function markConverted(Request $request, ?int $orderId = null): void
    {
        $id = $request->session()->pull('abandoned_cart_id');
        if (! $id) {
            return;
        }

        $update = [
            'status' => 'converted',
            'updated_at' => now(),
        ];

        if ($orderId && $this->hasColumn('abandoned_carts', 'order_id')) {
            $update['order_id'] = $orderId;
        }
        if ($this->hasColumn('abandoned_carts', 'converted_at')) {
            $update['converted_at'] = now();
        }

        DB::table('abandoned_carts')->where('id', $id)->update($update);
    }

    /**
     * Legacy integer wrapper for sending an initial reminder on an active cart.
     */
    public function remind($id): int
    {
        return $this->sendReminder((int) $id, false)['ok'] ? 1 : 0;
    }

    /**
     * Send or retry a cart recovery reminder email + customer notification.
     */
    public function sendReminder(int $id, bool $allowResend = false): array
    {
        $allowedStatuses = $allowResend ? ['active', 'reminded', 'recovered'] : ['active'];

        $cart = DB::table('abandoned_carts')
            ->where('id', $id)
            ->whereIn('status', $allowedStatuses)
            ->first();

        if (! $cart || trim((string) $cart->email) === '') {
            return [
                'ok' => false,
                'email_status' => 'missing',
                'message' => 'Cart has no recovery email or cannot be reminded in its current status.',
            ];
        }

        $items = (array) json_decode((string) $cart->items, true);
        if (array_sum($items) <= 0) {
            return [
                'ok' => false,
                'email_status' => 'empty',
                'message' => 'This cart contains no products to recover.',
            ];
        }

        $url = url('/recover-cart/'.$cart->recovery_token);
        $status = 'not_configured';
        $error = null;

        if (config('mail.username')) {
            try {
                Mail::raw(
                    'You left items worth ৳'.number_format((float) $cart->subtotal).' in your '.config('app.name').' cart. Restore your cart: '.$url,
                    function ($mail) use ($cart) {
                        $mail->to($cart->email)->subject('Your '.config('app.name').' cart is waiting');
                    }
                );
                $status = 'sent';
            } catch (\Throwable $e) {
                $status = 'failed';
                $error = substr($e->getMessage(), 0, 1000);
            }
        }

        $update = [
            'status' => 'reminded',
            'reminded_at' => now(),
            'email_status' => $status,
            'email_error' => $error,
            'updated_at' => now(),
        ];

        if ($this->hasColumn('abandoned_carts', 'reminder_count')) {
            $update['reminder_count'] = ((int) ($cart->reminder_count ?? 0)) + 1;
        }

        DB::table('abandoned_carts')->where('id', $id)->update($update);

        if ($cart->user_id && $this->hasTable('store_notifications')) {
            try {
                DB::table('store_notifications')->insert([
                    'recipient_type' => 'customer',
                    'user_id' => $cart->user_id,
                    'email' => $cart->email,
                    'title' => 'Your shopping cart is waiting',
                    'message' => 'You still have items worth ৳'.number_format((float) $cart->subtotal).' in your cart.',
                    'action_url' => $url,
                    'email_status' => $status,
                    'email_error' => $error,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (\Throwable $e) {
                // Notification insertion must not fail reminder processing.
            }
        }

        if ($status === 'sent') {
            return ['ok' => true, 'email_status' => $status, 'message' => 'Recovery reminder emailed and logged.'];
        }
        if ($status === 'failed') {
            return ['ok' => true, 'email_status' => $status, 'message' => 'Reminder marked, but SMTP delivery failed: '.$error];
        }

        return ['ok' => true, 'email_status' => $status, 'message' => 'Reminder recorded (SMTP mail is not configured; customer notification logged if registered).'];
    }

    /**
     * Send reminders in bulk for active email-equipped carts idle beyond threshold.
     */
    public function remindEligible(int $idleMinutes = self::DEFAULT_IDLE_MINUTES, int $limit = 50, bool $dryRun = false): array
    {
        $cutoff = Carbon::now()->subMinutes(max(1, $idleMinutes));

        $eligible = DB::table('abandoned_carts')
            ->where('status', 'active')
            ->whereNotNull('email')
            ->where('email', '<>', '')
            ->where('last_activity_at', '<=', $cutoff)
            ->orderBy('last_activity_at')
            ->limit(max(1, $limit))
            ->get();

        $summary = [
            'eligible' => $eligible->count(),
            'processed' => 0,
            'sent' => 0,
            'not_configured' => 0,
            'failed' => 0,
        ];

        if ($dryRun) {
            return $summary;
        }

        foreach ($eligible as $cart) {
            $result = $this->sendReminder((int) $cart->id, false);
            if ($result['ok']) {
                $summary['processed']++;
                if ($result['email_status'] === 'sent') {
                    $summary['sent']++;
                } elseif ($result['email_status'] === 'failed') {
                    $summary['failed']++;
                } else {
                    $summary['not_configured']++;
                }
            }
        }

        return $summary;
    }

    /**
     * Idempotently restore a saved cart from its token while filtering unavailable products safely.
     */
    public function restoreByToken(Request $request, string $token): ?array
    {
        $saved = DB::table('abandoned_carts')
            ->where('recovery_token', $token)
            ->whereIn('status', ['active', 'reminded', 'recovered'])
            ->first();

        if (! $saved) {
            return null;
        }

        $items = (array) json_decode((string) $saved->items, true);
        if (empty($items)) {
            return null;
        }

        $products = DB::table('product')
            ->whereNull('deleted_at')
            ->whereIn('id', array_keys($items))
            ->select('id', 'product_name', 'publication_status', 'product_condition', 'stock_tracking', 'stock_quantity', 'offer_price')
            ->get()
            ->keyBy('id');

        $cart = [];
        $skipped = [];
        foreach ($items as $rawId => $rawQty) {
            $productId = (int) $rawId;
            $qty = max(1, min(99, (int) $rawQty));
            $product = $products->get($productId);

            if (! $product || ! $product->publication_status || $product->product_condition !== 'In Stock') {
                $skipped[] = $product ? $product->product_name : 'Product #'.$productId;
                continue;
            }

            if ($product->stock_tracking && (int) $product->stock_quantity <= 0) {
                $skipped[] = $product->product_name;
                continue;
            }

            if ($product->stock_tracking && (int) $product->stock_quantity < $qty) {
                $qty = (int) $product->stock_quantity;
            }

            $cart[$productId] = $qty;
        }

        $request->session()->put('cart', $cart);
        $request->session()->put('abandoned_cart_id', $saved->id);
        if ($saved->email && ! auth()->check()) {
            $request->session()->put('cart_email', $saved->email);
        }

        DB::table('abandoned_carts')->where('id', $saved->id)->update([
            'status' => 'recovered',
            'recovered_at' => $saved->recovered_at ?: now(),
            'updated_at' => now(),
        ]);

        return [
            'cart' => $cart,
            'skipped' => $skipped,
        ];
    }

    /**
     * Build the enriched, filterable, paginated admin Cart Recovery dataset.
     */
    public function buildAdminList(Request $request, array $permissions): array
    {
        $status = (string) $request->query('status', 'all');
        if (! in_array($status, self::FILTER_STATUSES, true)) {
            $status = 'all';
        }

        $emailFilter = (string) $request->query('email_filter', '');
        if (! in_array($emailFilter, ['', 'has_email', 'no_email'], true)) {
            $emailFilter = '';
        }

        $search = trim((string) $request->query('q', ''));
        $cutoff = Carbon::now()->subMinutes(self::DEFAULT_IDLE_MINUTES);

        $counts = $this->summaryCounts($cutoff);
        $hasOrderId = $this->hasColumn('abandoned_carts', 'order_id');

        $query = DB::table('abandoned_carts as ac')
            ->leftJoin('users as u', 'u.id', '=', 'ac.user_id');

        $selects = ['ac.*', 'u.name as user_name'];
        if ($hasOrderId) {
            $query->leftJoin('orders as o', 'o.id', '=', 'ac.order_id');
            $selects[] = 'o.order_number as converted_order_number';
        }

        $query->select($selects);

        if ($status === 'ready') {
            $query->where('ac.status', 'active')
                ->whereNotNull('ac.email')
                ->where('ac.email', '<>', '')
                ->where('ac.last_activity_at', '<=', $cutoff);
        } elseif ($status === 'recovered') {
            $query->whereIn('ac.status', ['recovered', 'converted']);
        } elseif ($status !== 'all') {
            $query->where('ac.status', $status);
        }

        if ($emailFilter === 'has_email') {
            $query->whereNotNull('ac.email')->where('ac.email', '<>', '');
        } elseif ($emailFilter === 'no_email') {
            $query->where(function ($w) {
                $w->whereNull('ac.email')->orWhere('ac.email', '');
            });
        }

        if ($search !== '') {
            $term = '%'.$search.'%';
            $matchingProductIds = DB::table('product')
                ->where('product_name', 'like', $term)
                ->orWhere('sku', 'like', $term)
                ->pluck('id')
                ->all();

            $query->where(function ($q) use ($term, $search, $matchingProductIds, $hasOrderId) {
                $q->where('ac.email', 'like', $term)
                    ->orWhere('u.name', 'like', $term);

                if (ctype_digit($search)) {
                    $q->orWhere('ac.id', (int) $search);
                }

                if ($hasOrderId) {
                    $q->orWhere('o.order_number', 'like', $term);
                }

                foreach (array_slice($matchingProductIds, 0, 20) as $pid) {
                    $q->orWhere('ac.items', 'like', '%"'.(int) $pid.'"%');
                }
            });
        }

        $carts = $query->latest('ac.last_activity_at')->latest('ac.id')->paginate(20)->appends($request->query());

        $this->hydrateCartItems($carts, $cutoff);

        return [
            'carts' => $carts,
            'counts' => $counts,
            'filters' => [
                'status' => $status,
                'email_filter' => $emailFilter,
                'q' => $search,
            ],
            'idleMinutes' => self::DEFAULT_IDLE_MINUTES,
            'mailConfigured' => (bool) config('mail.username'),
            'canManageOrders' => in_array('orders', $permissions, true),
            'canManageCatalog' => in_array('catalog', $permissions, true),
        ];
    }

    private function summaryCounts(Carbon $cutoff): array
    {
        $active = (int) DB::table('abandoned_carts')->where('status', 'active')->count();
        $ready = (int) DB::table('abandoned_carts')
            ->where('status', 'active')
            ->whereNotNull('email')
            ->where('email', '<>', '')
            ->where('last_activity_at', '<=', $cutoff)
            ->count();
        $reminded = (int) DB::table('abandoned_carts')->where('status', 'reminded')->count();
        $recovered = (int) DB::table('abandoned_carts')->whereIn('status', ['recovered', 'converted'])->count();
        $converted = (int) DB::table('abandoned_carts')->where('status', 'converted')->count();
        $cleared = (int) DB::table('abandoned_carts')->where('status', 'cleared')->count();
        $all = (int) DB::table('abandoned_carts')->count();
        $hasEmail = (int) DB::table('abandoned_carts')
            ->whereIn('status', ['active', 'reminded', 'recovered'])
            ->whereNotNull('email')
            ->where('email', '<>', '')
            ->count();

        $activeValue = (float) DB::table('abandoned_carts')->whereIn('status', ['active', 'reminded'])->sum('subtotal');
        $recoveredValue = (float) DB::table('abandoned_carts')->whereIn('status', ['recovered', 'converted'])->sum('subtotal');

        $denominator = $active + $reminded + $recovered;
        $conversionRate = $denominator > 0 ? round(($recovered / $denominator) * 100, 1) : 0.0;

        return compact(
            'all',
            'active',
            'ready',
            'reminded',
            'recovered',
            'converted',
            'cleared',
            'hasEmail',
            'activeValue',
            'recoveredValue',
            'conversionRate'
        );
    }

    /**
     * Build the full Cart Details payload including product snapshots, live stock/pricing,
     * customer order history, and recovery notification history.
     */
    public function buildCartDetail(int $id, array $permissions): ?array
    {
        $cutoff = Carbon::now()->subMinutes(self::DEFAULT_IDLE_MINUTES);
        $hasOrderId = $this->hasColumn('abandoned_carts', 'order_id');

        $query = DB::table('abandoned_carts as ac')
            ->leftJoin('users as u', 'u.id', '=', 'ac.user_id')
            ->where('ac.id', $id);

        $selects = ['ac.*', 'u.name as user_name', 'u.created_at as user_joined_at'];
        if ($hasOrderId) {
            $query->leftJoin('orders as o', 'o.id', '=', 'ac.order_id');
            $selects[] = 'o.order_number as converted_order_number';
            $selects[] = 'o.status as converted_order_status';
            $selects[] = 'o.total as converted_order_total';
        }

        $cart = $query->select($selects)->first();
        if (! $cart) {
            return null;
        }

        $this->hydrateCartItems(collect([$cart]), $cutoff, true);

        $customerPhone = null;
        $priorOrdersCount = 0;
        $priorLifetimeSpend = 0.0;
        $recentOrders = collect();

        if ($this->hasTable('orders') && ($cart->user_id || trim((string) $cart->email) !== '')) {
            $orderQuery = DB::table('orders')->where(function ($q) use ($cart) {
                if ($cart->user_id) {
                    $q->where('user_id', (int) $cart->user_id);
                }
                if (trim((string) $cart->email) !== '') {
                    $method = $cart->user_id ? 'orWhereRaw' : 'whereRaw';
                    $q->{$method}('LOWER(email) = ?', [strtolower(trim((string) $cart->email))]);
                }
            });

            $priorOrdersCount = (int) (clone $orderQuery)->count();
            $priorLifetimeSpend = (float) (clone $orderQuery)->where('status', '<>', 'cancelled')->sum('total');
            $recentOrders = (clone $orderQuery)
                ->select('id', 'order_number', 'phone', 'total', 'status', 'created_at')
                ->latest('created_at')
                ->limit(5)
                ->get();

            $firstWithPhone = $recentOrders->first(function ($order) {
                return trim((string) $order->phone) !== '';
            });
            $customerPhone = $firstWithPhone ? $firstWithPhone->phone : null;
        }

        $notifications = collect();
        if ($this->hasTable('store_notifications') && ! empty($cart->recovery_token)) {
            $notifications = DB::table('store_notifications')
                ->where('recipient_type', 'customer')
                ->where('action_url', 'like', '%/recover-cart/'.$cart->recovery_token)
                ->latest('created_at')
                ->limit(10)
                ->get();
        }

        return [
            'cart' => $cart,
            'customerPhone' => $customerPhone,
            'priorOrdersCount' => $priorOrdersCount,
            'priorLifetimeSpend' => $priorLifetimeSpend,
            'recentOrders' => $recentOrders,
            'notifications' => $notifications,
            'idleMinutes' => self::DEFAULT_IDLE_MINUTES,
            'mailConfigured' => (bool) config('mail.username'),
            'canManageOrders' => in_array('orders', $permissions, true),
            'canManageCatalog' => in_array('catalog', $permissions, true),
        ];
    }

    /**
     * Attach or update a customer recovery email from admin Cart Details and optionally trigger a reminder.
     */
    public function updateRecoveryEmail(int $id, string $rawEmail, bool $sendNow = false): array
    {
        $cart = DB::table('abandoned_carts')->where('id', $id)->first();
        if (! $cart) {
            return ['ok' => false, 'message' => 'Saved cart not found.'];
        }

        if (in_array($cart->status, ['converted', 'cleared'], true)) {
            return ['ok' => false, 'message' => 'Cannot attach a recovery email to a '.$cart->status.' cart.'];
        }

        $email = $this->normalizedEmail($rawEmail);
        if (! $email) {
            return ['ok' => false, 'message' => 'Enter a valid email address.'];
        }

        DB::table('abandoned_carts')->where('id', $id)->update([
            'email' => $email,
            'email_status' => 'pending',
            'email_error' => null,
            'updated_at' => now(),
        ]);

        if ($sendNow) {
            return $this->sendReminder($id, true);
        }

        return ['ok' => true, 'message' => 'Recovery email saved for Cart #'.$id.'.'];
    }

    private function hydrateCartItems($carts, Carbon $cutoff, bool $includeTaxonomy = false): void
    {
        $productIds = [];
        foreach ($carts as $cart) {
            $decoded = (array) json_decode((string) $cart->items, true);
            foreach (array_keys($decoded) as $pid) {
                $productIds[(int) $pid] = (int) $pid;
            }
        }

        if (empty($productIds)) {
            $products = collect();
        } else {
            $query = Product::withTrashed()->whereIn('id', array_values($productIds));
            if ($includeTaxonomy) {
                $query->with(['category', 'manufacturer']);
            }
            $products = $query->get()->keyBy('id');
        }

        foreach ($carts as $cart) {
            $decoded = (array) json_decode((string) $cart->items, true);
            $parsed = [];
            $totalQty = 0;
            $liveSubtotal = 0.0;

            foreach ($decoded as $rawId => $rawQty) {
                $pid = (int) $rawId;
                $qty = max(1, (int) $rawQty);
                $totalQty += $qty;
                $product = $products->get($pid);

                $unitPrice = 0.0;
                $regularPrice = 0.0;
                $offerPrice = null;
                $hasOffer = false;
                if ($product) {
                    $regularPrice = (float) ($product->regular_price ?? 0);
                    $offerPrice = $product->offer_price !== null ? (float) $product->offer_price : null;
                    $unitPrice = (float) $product->selling_price;
                    if ($unitPrice <= 0 && $offerPrice !== null && $offerPrice > 0) {
                        $unitPrice = $offerPrice;
                    }
                    $hasOffer = (bool) $product->has_offer;
                }

                $lineTotal = $unitPrice * $qty;
                $liveSubtotal += $lineTotal;

                $parsed[] = [
                    'product_id' => $pid,
                    'product_name' => $product ? $product->product_name : 'Product #'.$pid,
                    'product_code' => $product ? ($product->product_id ?: null) : null,
                    'product_model' => $product ? ($product->product_model ?: null) : null,
                    'sku' => $product ? ($product->sku ?: null) : null,
                    'image_url' => $product ? $product->image_url : asset('asset/front-end/img/home/pic 1.jpg'),
                    'category_name' => ($includeTaxonomy && $product && $product->category) ? $product->category->category_name : null,
                    'brand_name' => ($includeTaxonomy && $product && $product->manufacturer) ? $product->manufacturer->manufacturer_name : null,
                    'regular_price' => $regularPrice,
                    'offer_price' => $offerPrice,
                    'has_offer' => $hasOffer,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'quantity' => $qty,
                    'stock_tracking' => $product ? (bool) $product->stock_tracking : false,
                    'stock_quantity' => $product ? (int) ($product->stock_quantity ?? 0) : 0,
                    'available' => $product && empty($product->deleted_at) && (int) $product->publication_status === 1 && $product->product_condition === 'In Stock' && (! $product->stock_tracking || (int) $product->stock_quantity > 0),
                    'deleted' => ! $product || ! empty($product->deleted_at),
                ];
            }

            $cart->parsed_items = $parsed;
            $cart->total_quantity = $totalQty;
            $cart->live_subtotal = $liveSubtotal;
            $cart->recovery_url = url('/recover-cart/'.$cart->recovery_token);
            $lastSeen = Carbon::parse($cart->last_activity_at);
            $cart->is_idle_ready = $cart->status === 'active'
                && trim((string) $cart->email) !== ''
                && $lastSeen->lte($cutoff);
            $cart->idle_human = $lastSeen->diffForHumans();
            $cart->reminder_count = (int) ($cart->reminder_count ?? 0);
            $cart->converted_order_number = $cart->converted_order_number ?? null;
        }
    }

    private function sellingPriceFor($product): float
    {
        $regular = (float) ($product->regular_price ?? 0);
        $offer = $product->offer_price !== null ? (float) $product->offer_price : null;
        $selling = (float) $product->selling_price;
        if ($selling <= 0 && $offer !== null && $offer > 0) {
            return $offer;
        }
        if ($selling <= 0 && $regular > 0) {
            return $regular;
        }

        return $selling;
    }

    private function normalizedEmail($value): ?string
    {
        $clean = strtolower(trim((string) $value));

        return filter_var($clean, FILTER_VALIDATE_EMAIL) ? $clean : null;
    }

    private function hasTable(string $table): bool
    {
        if (! array_key_exists($table, $this->schemaCache)) {
            $this->schemaCache[$table] = Schema::hasTable($table);
        }

        return $this->schemaCache[$table];
    }

    private function hasColumn(string $table, string $column): bool
    {
        $key = $table.'.'.$column;
        if (! array_key_exists($key, $this->schemaCache)) {
            $this->schemaCache[$key] = $this->hasTable($table) && Schema::hasColumn($table, $column);
        }

        return $this->schemaCache[$key];
    }
}
