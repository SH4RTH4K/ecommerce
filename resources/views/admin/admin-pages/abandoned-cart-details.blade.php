@extends('admin.admin-master')

@push('admin_styles')
@php $abandonedCssPath = public_path('asset/expert-admin/css/admin-abandoned-carts.css'); @endphp
<link href="{{ asset('asset/expert-admin/css/admin-abandoned-carts.css') }}@if(file_exists($abandonedCssPath))?v={{ filemtime($abandonedCssPath) }}@endif" rel="stylesheet">
@endpush

@section('admin_main_content')
@php
    $hasEmail = trim((string) $cart->email) !== '';
    $statusBadge = 'ac-badge--active';
    if ($cart->status === 'reminded') $statusBadge = 'ac-badge--reminded';
    elseif ($cart->status === 'recovered') $statusBadge = 'ac-badge--recovered';
    elseif ($cart->status === 'converted') $statusBadge = 'ac-badge--converted';
    elseif ($cart->status === 'cleared') $statusBadge = 'ac-badge--cleared';

    $priceDelta = (float) $cart->live_subtotal - (float) $cart->subtotal;
@endphp
<main id="content" class="span10 ac-page" tabindex="-1">
    <nav aria-label="Breadcrumb">
        <ul class="breadcrumb">
            <li><i class="icon-home" aria-hidden="true"></i> Admin <i class="icon-angle-right" aria-hidden="true"></i></li>
            <li><a href="{{ url('/abandoned-carts') }}">Abandoned Carts</a> <i class="icon-angle-right" aria-hidden="true"></i></li>
            <li>Cart #{{ $cart->id }}</li>
        </ul>
    </nav>

    <header class="ac-header">
        <div class="ac-header-copy">
            <h1>Abandoned Cart #{{ $cart->id }}</h1>
            <p>Full product line-item breakdown, live price &amp; stock check, customer purchase history, and recovery tools.</p>
        </div>
        <div class="ac-header-actions">
            <span class="ac-smtp-pill {{ $mailConfigured ? '' : 'ac-smtp-pill--warn' }}">
                <i class="{{ $mailConfigured ? 'icon-ok-sign' : 'icon-warning-sign' }}" aria-hidden="true"></i>
                {{ $mailConfigured ? 'SMTP mail ready' : 'SMTP not configured (logs only)' }}
            </span>
            <a class="ac-btn ac-btn--bulk" href="{{ url('/abandoned-carts') }}">
                <i class="icon-arrow-left" aria-hidden="true"></i> Back to queue
            </a>
        </div>
    </header>

    @if(session('message'))
        <div class="ac-alert ac-alert--success" role="alert">{{ session('message') }}</div>
    @endif

    @if(session('exception'))
        <div class="ac-alert ac-alert--error" role="alert">{{ session('exception') }}</div>
    @endif

    @if($errors->any())
        <div class="ac-alert ac-alert--error" role="alert">{{ $errors->first() }}</div>
    @endif

    {{-- Overview Bar --}}
    <section class="ac-kpi-grid" aria-label="Cart overview metrics">
        <div class="ac-kpi">
            <div class="ac-kpi-top">
                <span>Saved cart subtotal</span>
                <span class="ac-badge {{ $statusBadge }}">{{ ucfirst($cart->status) }}</span>
            </div>
            <strong>৳{{ number_format($cart->subtotal) }}</strong>
            <small>{{ number_format($cart->total_quantity) }} {{ $cart->total_quantity === 1 ? 'unit' : 'units' }} saved</small>
        </div>

        <div class="ac-kpi">
            <div class="ac-kpi-top">
                <span>Live catalog subtotal</span>
                @if(abs($priceDelta) >= 1)
                    <span class="ac-badge {{ $priceDelta > 0 ? 'ac-badge--active' : 'ac-badge--recovered' }}">
                        {{ $priceDelta > 0 ? '+' : '' }}৳{{ number_format($priceDelta) }} change
                    </span>
                @else
                    <span class="ac-badge ac-badge--sent">Unchanged</span>
                @endif
            </div>
            <strong>৳{{ number_format($cart->live_subtotal) }}</strong>
            <small>Current selling price of items in stock</small>
        </div>

        <div class="ac-kpi">
            <div class="ac-kpi-top">
                <span>Reminders sent</span>
                @if($cart->is_idle_ready)
                    <span class="ac-badge ac-badge--ready">Ready ({{ $idleMinutes }}m+)</span>
                @else
                    <span class="ac-badge ac-badge--neutral">{{ $cart->email_status }}</span>
                @endif
            </div>
            <strong>{{ number_format($cart->reminder_count) }}</strong>
            <small>Last active {{ $cart->idle_human }}</small>
        </div>

        <div class="ac-kpi">
            <div class="ac-kpi-top">
                <span>Customer order history</span>
                <span class="ac-badge ac-badge--neutral">{{ $cart->user_id ? 'Registered' : 'Guest' }}</span>
            </div>
            <strong>{{ number_format($priorOrdersCount) }}</strong>
            <small>৳{{ number_format($priorLifetimeSpend) }} non-cancelled spend</small>
        </div>
    </section>

    <div class="ac-detail-grid">
        {{-- Left Column: Product Breakdown & Notification Audit --}}
        <div class="ac-detail-col">
            <section class="ac-section" aria-label="Saved product items">
                <div class="ac-section-head">
                    <h2><i class="icon-shopping-cart" aria-hidden="true"></i> Products in cart ({{ count($cart->parsed_items) }} SKU{{ count($cart->parsed_items) === 1 ? '' : 's' }}, {{ number_format($cart->total_quantity) }} units)</h2>
                    <span class="ac-section-meta">Live catalog parity check</span>
                </div>

                @if(empty($cart->parsed_items))
                    <div class="ac-empty">No product items recorded in this cart.</div>
                @else
                    @foreach($cart->parsed_items as $item)
                        <article class="ac-detail-item">
                            <img class="ac-detail-thumb" src="{{ $item['image_url'] }}" alt="{{ $item['product_name'] }}" width="64" height="64">

                            <div class="ac-detail-item-info">
                                <h3 class="ac-detail-item-title">
                                    @if(!$item['deleted'])
                                        <a href="{{ url('/product-details/'.$item['product_id']) }}" target="_blank" rel="noopener noreferrer">{{ $item['product_name'] }}</a>
                                    @else
                                        <span>{{ $item['product_name'] }} (Unavailable / Deleted)</span>
                                    @endif
                                </h3>

                                <div class="ac-detail-specs">
                                    @if($item['product_code'])<span>Code: <strong>{{ $item['product_code'] }}</strong></span>@endif
                                    @if($item['product_model'])<span>Model: <strong>{{ $item['product_model'] }}</strong></span>@endif
                                    @if($item['sku'])<span>SKU: <strong>{{ $item['sku'] }}</strong></span>@endif
                                    @if($item['brand_name'])<span>Brand: <strong>{{ $item['brand_name'] }}</strong></span>@endif
                                    @if($item['category_name'])<span>Category: <strong>{{ $item['category_name'] }}</strong></span>@endif
                                </div>

                                <div class="ac-btn-row">
                                    @if($item['available'])
                                        <span class="ac-badge ac-badge--sent">
                                            {{ $item['stock_tracking'] ? $item['stock_quantity'].' in stock' : 'In Stock' }}
                                        </span>
                                    @else
                                        <span class="ac-badge ac-badge--failed">Unavailable / Out of stock</span>
                                    @endif

                                    @if(!$item['deleted'])
                                        <a class="ac-btn ac-btn--outline" href="{{ url('/product-details/'.$item['product_id']) }}" target="_blank" rel="noopener noreferrer">View product</a>
                                        @if($canManageCatalog)
                                            <a class="ac-btn ac-btn--outline" href="{{ url('/edit-product/'.$item['product_id']) }}">Edit SKU</a>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            <div class="ac-detail-price-col">
                                <strong>৳{{ number_format($item['line_total']) }}</strong>
                                <small>{{ $item['quantity'] }} &times; ৳{{ number_format($item['unit_price']) }}</small>
                                @if($item['has_offer'] && $item['regular_price'] > $item['unit_price'])
                                    <small>Regular ৳{{ number_format($item['regular_price']) }}</small>
                                @endif
                            </div>
                        </article>
                    @endforeach
                @endif
            </section>

            <section class="ac-section" aria-label="Reminder and notification log">
                <div class="ac-section-head">
                    <h2><i class="icon-bell" aria-hidden="true"></i> Notification &amp; delivery log</h2>
                    <span class="ac-section-meta">{{ $notifications->count() }} notification{{ $notifications->count() === 1 ? '' : 's' }}</span>
                </div>
                <div class="ac-detail-body">
                    @if(!empty($cart->email_error))
                        <div class="ac-error-note" style="margin-top:0;margin-bottom:12px;">Latest delivery error: {{ $cart->email_error }}</div>
                    @endif

                    @if($notifications->isEmpty())
                        <div class="ac-empty" style="padding:12px 0;">
                            No registered customer notifications recorded for this cart yet.
                            @if(!$cart->user_id && $hasEmail)
                                (Guest cart reminders deliver directly via email when SMTP is active.)
                            @endif
                        </div>
                    @else
                        <div class="ac-mini-list">
                            @foreach($notifications as $note)
                                <div class="ac-mini-row">
                                    <div>
                                        <strong>{{ $note->title }}</strong>
                                        <div style="color:#465d6e;">{{ $note->message }}</div>
                                    </div>
                                    <div style="text-align:right;">
                                        <span class="ac-badge {{ $note->email_status === 'sent' ? 'ac-badge--sent' : ($note->email_status === 'failed' ? 'ac-badge--failed' : 'ac-badge--active') }}">
                                            {{ str_replace('_', ' ', $note->email_status) }}
                                        </span>
                                        <div class="ac-item-meta">{{ date('M j, Y g:i A', strtotime($note->created_at)) }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Right Column: Customer Profile, Recovery Link, Attach Email & Actions --}}
        <div class="ac-detail-col">
            <section class="ac-section" aria-label="Customer and order context">
                <div class="ac-section-head">
                    <h2><i class="icon-user" aria-hidden="true"></i> Customer context</h2>
                    @if(!empty($cart->converted_order_number) && $canManageOrders)
                        <a class="ac-badge ac-badge--converted" href="{{ url('/manage-orders/'.$cart->order_id) }}">Order {{ $cart->converted_order_number }}</a>
                    @elseif(!empty($cart->converted_order_number))
                        <span class="ac-badge ac-badge--converted">Order {{ $cart->converted_order_number }}</span>
                    @endif
                </div>
                <div class="ac-detail-body">
                    <dl class="ac-dl">
                        <dt>Customer</dt>
                        <dd>{{ $cart->user_name ?: 'Guest shopper' }}</dd>

                        <dt>Recovery email</dt>
                        <dd>
                            @if($hasEmail)
                                <a href="mailto:{{ $cart->email }}">{{ $cart->email }}</a>
                            @else
                                <span class="ac-no-email">Not captured</span>
                            @endif
                        </dd>

                        <dt>Phone (from orders)</dt>
                        <dd>
                            @if($customerPhone)
                                <a href="tel:{{ $customerPhone }}">{{ $customerPhone }}</a>
                            @else
                                —
                            @endif
                        </dd>

                        @if(!empty($cart->user_joined_at))
                            <dt>Account created</dt>
                            <dd>{{ date('M j, Y', strtotime($cart->user_joined_at)) }}</dd>
                        @endif

                        <dt>Cart activity</dt>
                        <dd>{{ date('M j, Y g:i A', strtotime($cart->last_activity_at)) }}</dd>

                        @if(!empty($cart->reminded_at))
                            <dt>Last reminded</dt>
                            <dd>{{ date('M j, Y g:i A', strtotime($cart->reminded_at)) }} ({{ max(1, $cart->reminder_count) }}&times;)</dd>
                        @endif

                        @if(!empty($cart->recovered_at))
                            <dt>Cart restored</dt>
                            <dd>{{ date('M j, Y g:i A', strtotime($cart->recovered_at)) }}</dd>
                        @endif

                        @if(!empty($cart->converted_at))
                            <dt>Converted to order</dt>
                            <dd>{{ date('M j, Y g:i A', strtotime($cart->converted_at)) }}</dd>
                        @endif
                    </dl>

                    @if($recentOrders->isNotEmpty())
                        <h3 style="margin:12px 0 8px;font-size:13px;color:#14364d;">Recent orders by this customer</h3>
                        <div class="ac-mini-list">
                            @foreach($recentOrders as $ord)
                                <div class="ac-mini-row">
                                    <span>
                                        @if($canManageOrders)
                                            <a href="{{ url('/manage-orders/'.$ord->id) }}"><strong>{{ $ord->order_number }}</strong></a>
                                        @else
                                            <strong>{{ $ord->order_number }}</strong>
                                        @endif
                                        · {{ date('M j, Y', strtotime($ord->created_at)) }}
                                    </span>
                                    <span>
                                        <strong>৳{{ number_format($ord->total) }}</strong>
                                        <span class="ac-badge ac-badge--neutral">{{ ucfirst($ord->status) }}</span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            <section class="ac-section" aria-label="Recovery link and email outreach">
                <div class="ac-section-head">
                    <h2><i class="icon-envelope" aria-hidden="true"></i> Recovery outreach</h2>
                </div>
                <div class="ac-detail-body">
                    @if(in_array($cart->status, ['active', 'reminded', 'recovered'], true))
                        <div class="ac-field" style="margin-bottom:14px;">
                            <label for="ac-detail-recovery-link">Direct recovery link</label>
                            <div class="ac-copy-row">
                                <input id="ac-detail-recovery-link" type="text" readonly class="ac-copy-input" value="{{ $cart->recovery_url }}">
                                <button type="button"
                                        class="ac-btn ac-btn--outline"
                                        data-copy-target="ac-detail-recovery-link"
                                        aria-label="Copy link for cart #{{ $cart->id }}">Copy link</button>
                            </div>
                        </div>

                        <form method="post" action="{{ url('/abandoned-carts/'.$cart->id.'/email') }}" style="margin:0 0 16px;">
                            {{ csrf_field() }}
                            <div class="ac-field">
                                <label for="ac-detail-email">{{ $hasEmail ? 'Update customer recovery email' : 'Attach customer recovery email (from phone/chat)' }}</label>
                                <input id="ac-detail-email" type="email" name="email" value="{{ old('email', $cart->email) }}" placeholder="customer@example.com" required>
                            </div>
                            <label class="ac-checkbox-row" for="ac-detail-send-now">
                                <input id="ac-detail-send-now" type="checkbox" name="send_now" value="1" checked>
                                <span>Send reminder immediately after saving email</span>
                            </label>
                            <button type="submit" class="ac-btn ac-btn--primary">Save email</button>
                        </form>
                    @endif

                    <div class="ac-btn-row">
                        @if($cart->status === 'active' && $hasEmail)
                            <form method="post" action="{{ url('/abandoned-carts/'.$cart->id.'/remind') }}" style="margin:0">
                                {{ csrf_field() }}
                                <button type="submit" class="ac-btn ac-btn--approve" aria-label="Send reminder for cart #{{ $cart->id }}">Send reminder</button>
                            </form>
                        @elseif(in_array($cart->status, ['reminded', 'recovered'], true) && $hasEmail)
                            <form method="post" action="{{ url('/abandoned-carts/'.$cart->id.'/remind') }}" style="margin:0">
                                {{ csrf_field() }}
                                <input type="hidden" name="retry" value="1">
                                <button type="submit" class="ac-btn ac-btn--outline" aria-label="Retry reminder for cart #{{ $cart->id }}">Retry reminder</button>
                            </form>
                        @endif

                        <form method="post" action="{{ url('/abandoned-carts/'.$cart->id.'/delete') }}" style="margin:0">
                            {{ csrf_field() }}
                            <input type="hidden" name="return_to" value="list">
                            <button type="submit"
                                    class="ac-btn ac-btn--danger"
                                    aria-label="Delete saved cart #{{ $cart->id }}"
                                    onclick="return confirm('Delete saved cart #{{ $cart->id }} permanently?')">Delete</button>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </div>
</main>
<script>
document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-copy-target]');
    if (!button) return;
    var input = document.getElementById(button.getAttribute('data-copy-target'));
    if (!input) return;
    var original = button.textContent;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(input.value).then(function () {
            button.textContent = 'Copied';
            setTimeout(function () { button.textContent = original; }, 1600);
        });
    } else {
        input.select();
        document.execCommand('copy');
        button.textContent = 'Copied';
        setTimeout(function () { button.textContent = original; }, 1600);
    }
});
</script>
@endsection
