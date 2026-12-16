@extends('admin.admin-master')

@push('admin_styles')
@php $abandonedCssPath = public_path('asset/expert-admin/css/admin-abandoned-carts.css'); @endphp
<link href="{{ asset('asset/expert-admin/css/admin-abandoned-carts.css') }}@if(file_exists($abandonedCssPath))?v={{ filemtime($abandonedCssPath) }}@endif" rel="stylesheet">
@endpush

@section('admin_main_content')
<main id="content" class="span10 ac-page" tabindex="-1">
    <nav aria-label="Breadcrumb">
        <ul class="breadcrumb">
            <li><i class="icon-home" aria-hidden="true"></i> Admin <i class="icon-angle-right" aria-hidden="true"></i></li>
            <li>Abandoned Carts</li>
        </ul>
    </nav>

    <header class="ac-header">
        <div class="ac-header-copy">
            <h1>Cart Recovery &amp; Abandoned Carts</h1>
            <p>Monitor open shopper carts, inspect product line items, send recovery links, and track checkout conversions.</p>
        </div>
        <div class="ac-header-actions">
            <span class="ac-smtp-pill {{ $mailConfigured ? '' : 'ac-smtp-pill--warn' }}">
                <i class="{{ $mailConfigured ? 'icon-ok-sign' : 'icon-warning-sign' }}" aria-hidden="true"></i>
                {{ $mailConfigured ? 'SMTP mail ready' : 'SMTP not configured (logs only)' }}
            </span>
            @if($counts['ready'] > 0)
                <form method="post" action="{{ url('/abandoned-carts/remind-eligible') }}" style="margin:0">
                    {{ csrf_field() }}
                    <button type="submit" class="ac-btn ac-btn--bulk" onclick="return confirm('Send recovery reminders to {{ $counts['ready'] }} idle cart(s)?')">
                        <i class="icon-envelope" aria-hidden="true"></i>
                        Remind {{ number_format($counts['ready']) }} idle {{ $counts['ready'] === 1 ? 'cart' : 'carts' }}
                    </button>
                </form>
            @endif
        </div>
    </header>

    @if(session('message'))
        <div class="ac-alert ac-alert--success" role="alert">{{ session('message') }}</div>
    @endif

    @if(session('exception'))
        <div class="ac-alert ac-alert--error" role="alert">{{ session('exception') }}</div>
    @endif

    {{-- 4-Column Summary KPI Strip --}}
    <section class="ac-kpi-grid" aria-label="Cart recovery summary">
        <a class="ac-kpi {{ $filters['status'] === 'active' ? 'is-active' : '' }}" href="{{ url('/abandoned-carts?status=active') }}">
            <div class="ac-kpi-top">
                <span>Active carts</span>
                <span class="ac-badge ac-badge--active">Open</span>
            </div>
            <strong>{{ number_format($counts['active']) }}</strong>
            <small>৳{{ number_format($counts['activeValue']) }} open &amp; reminded value</small>
        </a>

        <a class="ac-kpi {{ $filters['status'] === 'ready' ? 'is-active' : '' }}" href="{{ url('/abandoned-carts?status=ready') }}">
            <div class="ac-kpi-top">
                <span>Ready to remind ({{ $idleMinutes }}m+)</span>
                <span class="ac-badge ac-badge--ready">Actionable</span>
            </div>
            <strong>{{ number_format($counts['ready']) }}</strong>
            <small>Idle with contactable recovery email</small>
        </a>

        <a class="ac-kpi {{ $filters['status'] === 'reminded' ? 'is-active' : '' }}" href="{{ url('/abandoned-carts?status=reminded') }}">
            <div class="ac-kpi-top">
                <span>Reminded carts</span>
                <span class="ac-badge ac-badge--reminded">Outreach</span>
            </div>
            <strong>{{ number_format($counts['reminded']) }}</strong>
            <small>{{ number_format($counts['hasEmail']) }} contactable carts total</small>
        </a>

        <a class="ac-kpi {{ $filters['status'] === 'recovered' ? 'is-active' : '' }}" href="{{ url('/abandoned-carts?status=recovered') }}">
            <div class="ac-kpi-top">
                <span>Recovered &amp; converted</span>
                <span class="ac-badge ac-badge--recovered">{{ number_format($counts['conversionRate'], 1) }}% rate</span>
            </div>
            <strong>{{ number_format($counts['recovered']) }}</strong>
            <small>৳{{ number_format($counts['recoveredValue']) }} recovered / ordered</small>
        </a>
    </section>

    {{-- Tabs & Search Toolbar --}}
    <section class="ac-toolbar" aria-label="Filter abandoned carts">
        <nav class="ac-tabs" aria-label="Cart status filters">
            @php
                $tabDefs = [
                    'all' => ['label' => 'All Carts', 'count' => $counts['all']],
                    'active' => ['label' => 'Active', 'count' => $counts['active']],
                    'ready' => ['label' => 'Ready ('.$idleMinutes.'m+)', 'count' => $counts['ready']],
                    'reminded' => ['label' => 'Reminded', 'count' => $counts['reminded']],
                    'recovered' => ['label' => 'Recovered & Converted', 'count' => $counts['recovered']],
                    'converted' => ['label' => 'Converted Only', 'count' => $counts['converted']],
                    'cleared' => ['label' => 'Cleared', 'count' => $counts['cleared']],
                ];
            @endphp
            @foreach($tabDefs as $tabKey => $tabMeta)
                @php
                    $isActiveTab = $filters['status'] === $tabKey;
                    $tabParams = array_filter([
                        'status' => $tabKey === 'all' ? null : $tabKey,
                        'email_filter' => $filters['email_filter'] ?: null,
                        'q' => $filters['q'] ?: null,
                    ]);
                @endphp
                <a class="ac-tab {{ $isActiveTab ? 'is-active' : '' }}"
                   href="{{ url('/abandoned-carts'.(!empty($tabParams) ? '?'.http_build_query($tabParams) : '')) }}"
                   @if($isActiveTab) aria-current="page" @endif>
                    <span>{{ $tabMeta['label'] }}</span>
                    <span class="ac-tab-count">{{ number_format($tabMeta['count']) }}</span>
                </a>
            @endforeach
        </nav>

        <form class="ac-filter-form" method="get" action="{{ url('/abandoned-carts') }}">
            @if($filters['status'] !== 'all')
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @endif
            <div class="ac-field">
                <label for="ac-filter-q">Search carts</label>
                <input id="ac-filter-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Email, customer name, Cart #, Order #, or product...">
            </div>
            <div class="ac-field">
                <label for="ac-filter-email">Email availability</label>
                <select id="ac-filter-email" name="email_filter">
                    <option value="">All shoppers</option>
                    <option value="has_email" {{ $filters['email_filter'] === 'has_email' ? 'selected' : '' }}>Has recovery email</option>
                    <option value="no_email" {{ $filters['email_filter'] === 'no_email' ? 'selected' : '' }}>Guest without email</option>
                </select>
            </div>
            <div class="ac-filter-actions">
                <button type="submit" class="ac-btn ac-btn--primary">Apply</button>
                <a class="ac-btn ac-btn--outline" href="{{ url('/abandoned-carts') }}">Reset</a>
            </div>
        </form>
    </section>

    {{-- Cart Recovery Queue --}}
    <section class="ac-section" aria-label="Cart recovery queue">
        <div class="ac-section-head">
            <h2><i class="icon-shopping-cart" aria-hidden="true"></i> Cart recovery queue ({{ number_format($carts->total()) }})</h2>
            <span class="ac-section-meta">Showing {{ $carts->count() }} of {{ number_format($carts->total()) }}</span>
        </div>

        @if($carts->isEmpty())
            <div class="ac-empty">No saved carts match the active filters.</div>
        @else
            <div class="ac-card-list">
                @foreach($carts as $cart)
                    @php
                        $statusBadge = 'ac-badge--active';
                        if ($cart->status === 'reminded') $statusBadge = 'ac-badge--reminded';
                        elseif ($cart->status === 'recovered') $statusBadge = 'ac-badge--recovered';
                        elseif ($cart->status === 'converted') $statusBadge = 'ac-badge--converted';
                        elseif ($cart->status === 'cleared') $statusBadge = 'ac-badge--cleared';

                        $hasEmail = trim((string) $cart->email) !== '';
                        $emailLabel = 'No email';
                        $emailBadgeClass = 'ac-badge--neutral';
                        if ($hasEmail) {
                            if ($cart->email_status === 'sent') {
                                $emailLabel = 'Email sent';
                                $emailBadgeClass = 'ac-badge--sent';
                            } elseif ($cart->email_status === 'failed') {
                                $emailLabel = 'Email failed';
                                $emailBadgeClass = 'ac-badge--failed';
                            } elseif ($cart->email_status === 'not_configured') {
                                $emailLabel = 'SMTP not configured';
                                $emailBadgeClass = 'ac-badge--active';
                            } else {
                                $emailLabel = 'Ready to send';
                                $emailBadgeClass = 'ac-badge--reminded';
                            }
                        }
                    @endphp
                    <article class="ac-card">
                        <div class="ac-card-main">
                            <div class="ac-meta-row">
                                <span class="ac-id-tag">Cart #{{ $cart->id }}</span>
                                <span class="ac-badge {{ $statusBadge }}">{{ ucfirst($cart->status) }}</span>
                                @if($cart->is_idle_ready)
                                    <span class="ac-badge ac-badge--ready">Ready to remind</span>
                                @endif
                                <span class="ac-badge {{ $emailBadgeClass }}">{{ $emailLabel }}</span>
                                @if($cart->user_id)
                                    <span class="ac-badge ac-badge--neutral">Registered</span>
                                @else
                                    <span class="ac-badge ac-badge--neutral">Guest</span>
                                @endif
                                @if(!empty($cart->converted_order_number) && $canManageOrders)
                                    <a class="ac-badge ac-badge--converted" href="{{ url('/manage-orders/'.$cart->order_id) }}">Order {{ $cart->converted_order_number }}</a>
                                @elseif(!empty($cart->converted_order_number))
                                    <span class="ac-badge ac-badge--converted">Order {{ $cart->converted_order_number }}</span>
                                @endif
                            </div>

                            <div class="ac-customer-line">
                                <strong>{{ $cart->user_name ?: 'Guest shopper' }}</strong>
                                @if($hasEmail)
                                    <a href="mailto:{{ $cart->email }}">{{ $cart->email }}</a>
                                @else
                                    <span class="ac-no-email">No recovery email captured yet</span>
                                @endif
                            </div>

                            <div class="ac-items-list" aria-label="Cart items for cart #{{ $cart->id }}">
                                @forelse($cart->parsed_items as $item)
                                    <div class="ac-item-row">
                                        <div class="ac-item-main">
                                            <img class="ac-item-thumb" src="{{ $item['image_url'] }}" alt="{{ $item['product_name'] }}" width="38" height="38" loading="lazy">
                                            <span class="ac-item-name">
                                                @if(!$item['deleted'])
                                                    <a href="{{ url('/product-details/'.$item['product_id']) }}" target="_blank" rel="noopener noreferrer">{{ $item['product_name'] }}</a>
                                                @else
                                                    <span>{{ $item['product_name'] }} (Unavailable)</span>
                                                @endif
                                                @if($item['sku'])
                                                    <small style="color:#526878">({{ $item['sku'] }})</small>
                                                @endif
                                            </span>
                                        </div>
                                        <span class="ac-item-meta">
                                            {{ $item['quantity'] }} &times; ৳{{ number_format($item['unit_price']) }}
                                            @if(!$item['available'])
                                                · Out of stock
                                            @endif
                                        </span>
                                    </div>
                                @empty
                                    <div class="ac-item-row"><span>No stored line items.</span></div>
                                @endforelse
                            </div>

                            <div class="ac-timestamps">
                                <span>Last active: {{ date('M j, Y g:i A', strtotime($cart->last_activity_at)) }} ({{ $cart->idle_human }})</span>
                                @if(!empty($cart->reminded_at))
                                    <span>· Reminded: {{ date('M j, Y g:i A', strtotime($cart->reminded_at)) }} ({{ max(1, $cart->reminder_count) }}&times;)</span>
                                @endif
                                @if(!empty($cart->recovered_at))
                                    <span>· Restored: {{ date('M j, Y g:i A', strtotime($cart->recovered_at)) }}</span>
                                @endif
                                @if(!empty($cart->converted_at))
                                    <span>· Converted: {{ date('M j, Y g:i A', strtotime($cart->converted_at)) }}</span>
                                @endif
                            </div>

                            @if(!empty($cart->email_error))
                                <div class="ac-error-note">Mail delivery error: {{ $cart->email_error }}</div>
                            @endif
                        </div>

                        <div class="ac-card-side">
                            <div class="ac-value-box">
                                <strong>৳{{ number_format($cart->subtotal) }}</strong>
                                <span>{{ number_format($cart->total_quantity) }} {{ $cart->total_quantity === 1 ? 'unit' : 'units' }}</span>
                            </div>

                            @if(in_array($cart->status, ['active', 'reminded', 'recovered'], true))
                                <div class="ac-copy-row">
                                    <label for="ac-link-{{ $cart->id }}" class="admin-sr-only">Recovery URL for Cart #{{ $cart->id }}</label>
                                    <input id="ac-link-{{ $cart->id }}" type="text" readonly class="ac-copy-input" value="{{ $cart->recovery_url }}">
                                    <button type="button"
                                            class="ac-btn ac-btn--outline"
                                            data-copy-target="ac-link-{{ $cart->id }}"
                                            aria-label="Copy link for cart #{{ $cart->id }}">Copy link</button>
                                </div>
                            @endif

                            <div class="ac-btn-row">
                                <a class="ac-btn ac-btn--primary"
                                   href="{{ url('/abandoned-carts/'.$cart->id) }}"
                                   aria-label="Details for cart #{{ $cart->id }}">Details</a>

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
                                    <button type="submit"
                                            class="ac-btn ac-btn--danger"
                                            aria-label="Delete saved cart #{{ $cart->id }}"
                                            onclick="return confirm('Delete saved cart #{{ $cart->id }}?')">Delete</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if($carts->hasPages())
                <div class="ac-pagination">{{ $carts->links() }}</div>
            @endif
        @endif
    </section>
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
