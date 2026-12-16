@extends('admin.admin-master')

@push('admin_styles')
@php $inboxCssPath = public_path('asset/expert-admin/css/admin-customer-inbox.css'); @endphp
<link href="{{ asset('asset/expert-admin/css/admin-customer-inbox.css') }}@if(file_exists($inboxCssPath))?v={{ filemtime($inboxCssPath) }}@endif" rel="stylesheet">
@endpush

@section('admin_main_content')
@php
    $returnQuery = request()->getQueryString() ?: '';
@endphp
<main id="content" class="span10 ci-page" tabindex="-1">
    <nav aria-label="Breadcrumb">
        <ul class="breadcrumb">
            <li><i class="icon-home" aria-hidden="true"></i> Admin <i class="icon-angle-right" aria-hidden="true"></i></li>
            <li>Customer Inbox</li>
        </ul>
    </nav>

    <header class="ci-header">
        <div class="ci-header-copy">
            <h1>Customer Inbox</h1>
            <p>Review product feedback, answer pre-sale questions, and resolve customer support tickets in one place.</p>
        </div>
        <div class="ci-header-actions">
            <span class="ci-attention-pill">
                <i class="icon-inbox" aria-hidden="true"></i>
                {{ number_format($counts['total_attention']) }} {{ $counts['total_attention'] === 1 ? 'item' : 'items' }} needing attention
            </span>
            @if($canManageClaims)
                <a class="ci-header-link" href="{{ url('/service-claims') }}">
                    <i class="icon-legal" aria-hidden="true"></i>
                    Warranty &amp; RMA ({{ number_format($counts['open_claims']) }})
                </a>
            @endif
        </div>
    </header>

    @if(session('message'))
        <div class="ci-alert ci-alert--success" role="alert">{{ session('message') }}</div>
    @endif

    @if(session('exception'))
        <div class="ci-alert ci-alert--error" role="alert">{{ session('exception') }}</div>
    @endif

    @if($errors->any())
        <div class="ci-alert ci-alert--error" role="alert">
            <strong>Please check the form input:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Queue Summary KPI Strip --}}
    <section class="ci-kpi-grid" aria-label="Inbox queue summary">
        <a class="ci-kpi" href="{{ url('/customer-inbox?tab=support&status=open') }}">
            <div class="ci-kpi-top">
                <span>Open support tickets</span>
                <span class="ci-badge {{ $counts['support_open'] > 0 ? 'ci-badge--pending' : 'ci-badge--resolved' }}">Support</span>
            </div>
            <strong>{{ number_format($counts['support_open']) }}</strong>
            <small>{{ number_format($counts['support_total']) }} total submitted</small>
        </a>

        <a class="ci-kpi" href="{{ url('/customer-inbox?tab=questions&status=unanswered') }}">
            <div class="ci-kpi-top">
                <span>Pending product Q&amp;A</span>
                <span class="ci-badge {{ $counts['questions_pending'] > 0 ? 'ci-badge--pending' : 'ci-badge--resolved' }}">Questions</span>
            </div>
            <strong>{{ number_format($counts['questions_pending']) }}</strong>
            <small>{{ number_format($counts['questions_total']) }} total questions</small>
        </a>

        <a class="ci-kpi" href="{{ url('/customer-inbox?tab=reviews&status=pending') }}">
            <div class="ci-kpi-top">
                <span>Pending product reviews</span>
                <span class="ci-badge {{ $counts['reviews_pending'] > 0 ? 'ci-badge--pending' : 'ci-badge--resolved' }}">Reviews</span>
            </div>
            <strong>{{ number_format($counts['reviews_pending']) }}</strong>
            <small>{{ number_format($counts['reviews_total']) }} total reviews</small>
        </a>

        @if($canManageClaims)
            <a class="ci-kpi" href="{{ url('/service-claims') }}">
                <div class="ci-kpi-top">
                    <span>Open warranty / RMA</span>
                    <span class="ci-badge ci-badge--progress">Claims</span>
                </div>
                <strong>{{ number_format($counts['open_claims']) }}</strong>
                <small>Manage repair &amp; warranty claims</small>
            </a>
        @endif
    </section>

    {{-- Navigation Tabs & Unified Search/Filter Toolbar --}}
    <section class="ci-toolbar" aria-label="Filter customer inbox">
        <nav class="ci-tabs" aria-label="Inbox channels">
            <a class="ci-tab {{ $tab === 'all' ? 'is-active' : '' }}" href="{{ url('/customer-inbox'.($filters['q'] ? '?tab=all&q='.urlencode($filters['q']) : '')) }}">
                <span>All Channels</span>
                <span class="ci-tab-count">{{ number_format($counts['total_attention']) }}</span>
            </a>
            <a class="ci-tab {{ $tab === 'support' ? 'is-active' : '' }}" href="{{ url('/customer-inbox?tab=support'.($filters['q'] ? '&q='.urlencode($filters['q']) : '')) }}">
                <span>Support Requests</span>
                <span class="ci-tab-count">{{ number_format($counts['support_open']) }}</span>
            </a>
            <a class="ci-tab {{ $tab === 'questions' ? 'is-active' : '' }}" href="{{ url('/customer-inbox?tab=questions'.($filters['q'] ? '&q='.urlencode($filters['q']) : '')) }}">
                <span>Product Questions</span>
                <span class="ci-tab-count">{{ number_format($counts['questions_pending']) }}</span>
            </a>
            <a class="ci-tab {{ $tab === 'reviews' ? 'is-active' : '' }}" href="{{ url('/customer-inbox?tab=reviews'.($filters['q'] ? '&q='.urlencode($filters['q']) : '')) }}">
                <span>Product Reviews</span>
                <span class="ci-tab-count">{{ number_format($counts['reviews_pending']) }}</span>
            </a>
        </nav>

        <form class="ci-filter-form" method="get" action="{{ url('/customer-inbox') }}">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="ci-field">
                <label for="ci-filter-q">Search inbox</label>
                <input id="ci-filter-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Customer name, email, phone, order #, or product...">
            </div>
            <div class="ci-field">
                <label for="ci-filter-status">Status filter</label>
                <select id="ci-filter-status" name="status">
                    <option value="">All statuses</option>
                    <option value="attention" {{ $filters['status'] === 'attention' ? 'selected' : '' }}>Needs attention</option>
                    @if($tab === 'all' || $tab === 'support')
                        <option value="new" {{ $filters['status'] === 'new' ? 'selected' : '' }}>Support: New</option>
                        <option value="in_progress" {{ $filters['status'] === 'in_progress' ? 'selected' : '' }}>Support: In progress</option>
                        <option value="resolved" {{ $filters['status'] === 'resolved' ? 'selected' : '' }}>Support: Resolved</option>
                        <option value="closed" {{ $filters['status'] === 'closed' ? 'selected' : '' }}>Support: Closed</option>
                        <option value="spam" {{ $filters['status'] === 'spam' ? 'selected' : '' }}>Support: Spam</option>
                    @endif
                    @if($tab === 'all' || $tab === 'questions')
                        <option value="unanswered" {{ $filters['status'] === 'unanswered' ? 'selected' : '' }}>Q&amp;A: Unanswered</option>
                        <option value="hidden" {{ $filters['status'] === 'hidden' ? 'selected' : '' }}>Q&amp;A: Hidden</option>
                    @endif
                    @if($tab === 'all' || $tab === 'reviews' || $tab === 'questions')
                        <option value="pending" {{ $filters['status'] === 'pending' ? 'selected' : '' }}>Pending moderation</option>
                        <option value="published" {{ $filters['status'] === 'published' ? 'selected' : '' }}>Published</option>
                    @endif
                </select>
            </div>
            <div class="ci-field">
                <label for="ci-filter-rating">Review rating</label>
                <select id="ci-filter-rating" name="rating">
                    <option value="">All ratings</option>
                    @for($r = 5; $r >= 1; $r--)
                        <option value="{{ $r }}" {{ (int) $filters['rating'] === $r ? 'selected' : '' }}>{{ $r }} star{{ $r === 1 ? '' : 's' }}</option>
                    @endfor
                </select>
            </div>
            <div class="ci-filter-actions">
                <button type="submit" class="ci-btn ci-btn--primary">Apply</button>
                <a class="ci-btn ci-btn--outline" href="{{ url('/customer-inbox'.($tab !== 'all' ? '?tab='.$tab : '')) }}">Reset</a>
            </div>
        </form>
    </section>

    {{-- Section 1: Support Requests --}}
    @if($tab === 'all' || $tab === 'support')
        <section class="ci-section" aria-label="Support requests">
            <div class="ci-section-head">
                <h2><i class="icon-envelope" aria-hidden="true"></i> Support Requests ({{ $tab === 'support' ? number_format($supportRequests->total()) : number_format($supportRequests->count()) }})</h2>
                @if($tab === 'all' && $counts['support_total'] > 15)
                    <a class="ci-section-head-link" href="{{ url('/customer-inbox?tab=support') }}">View all {{ number_format($counts['support_total']) }} tickets</a>
                @endif
            </div>

            @if($supportRequests->isEmpty())
                <div class="ci-empty">No support requests match the current filter.</div>
            @else
                <div class="ci-card-list">
                    @foreach($supportRequests as $ticket)
                        @php
                            $statusClass = 'ci-badge--new';
                            if ($ticket->status === 'in_progress') $statusClass = 'ci-badge--progress';
                            elseif ($ticket->status === 'resolved') $statusClass = 'ci-badge--resolved';
                            elseif ($ticket->status === 'closed') $statusClass = 'ci-badge--closed';
                            elseif ($ticket->status === 'spam') $statusClass = 'ci-badge--spam';
                            $isTargetTicket = old('item_ref') === 'support-'.$ticket->id;
                        @endphp
                        <article class="ci-card">
                            <div class="ci-card-main">
                                <div class="ci-card-meta-row">
                                    <span class="ci-badge {{ $statusClass }}">{{ ucwords(str_replace('_', ' ', $ticket->status)) }}</span>
                                    @if(!empty($ticket->order_number))
                                        @if($canManageOrders)
                                            <a class="ci-badge ci-badge--progress" href="{{ url('/manage-orders?search='.urlencode($ticket->order_number)) }}">Order {{ $ticket->order_number }}</a>
                                        @else
                                            <span class="ci-badge ci-badge--hidden">Order {{ $ticket->order_number }}</span>
                                        @endif
                                    @endif
                                    @if(!empty($ticket->created_at))
                                        <span class="ci-timestamp">Submitted {{ date('M j, Y g:i A', strtotime($ticket->created_at)) }}</span>
                                    @endif
                                </div>

                                <h3 class="ci-item-title">{{ $ticket->subject }}</h3>

                                <div class="ci-customer-meta">
                                    <span><strong>{{ $ticket->customer_name }}</strong></span>
                                    @if(!empty($ticket->email))
                                        <a href="mailto:{{ $ticket->email }}">{{ $ticket->email }}</a>
                                    @endif
                                    @if(!empty($ticket->phone))
                                        <a href="tel:{{ $ticket->phone }}">{{ $ticket->phone }}</a>
                                    @endif
                                </div>

                                <div class="ci-body-box">{{ $ticket->message }}</div>

                                @if($hasSupportReplyColumns && !empty($ticket->customer_reply))
                                    <div class="ci-reply-preview">
                                        <strong>Customer reply</strong>
                                        @if(!empty($ticket->replied_at))
                                            <span>({{ date('M j, Y g:i A', strtotime($ticket->replied_at)) }}{{ !empty($ticket->replied_by) ? ' · '.$ticket->replied_by : '' }})</span>
                                        @endif
                                        <div>{{ $ticket->customer_reply }}</div>
                                    </div>
                                @endif
                            </div>

                            <div class="ci-card-side">
                                <form class="ci-form" method="post" action="{{ url('/support/'.$ticket->id.'/update') }}">
                                    {{ csrf_field() }}
                                    <input type="hidden" name="return_query" value="{{ $returnQuery }}">
                                    <input type="hidden" name="item_ref" value="support-{{ $ticket->id }}">

                                    <div class="ci-field">
                                        <label for="ci-sup-status-{{ $ticket->id }}">Ticket status</label>
                                        <select id="ci-sup-status-{{ $ticket->id }}" name="status">
                                            @foreach(['new' => 'New', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed', 'spam' => 'Spam'] as $stKey => $stLabel)
                                                <option value="{{ $stKey }}" {{ ($isTargetTicket ? old('status', $ticket->status) : $ticket->status) === $stKey ? 'selected' : '' }}>{{ $stLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    @if($hasSupportReplyColumns)
                                        <div class="ci-field">
                                            <label for="ci-sup-reply-{{ $ticket->id }}">Customer reply (sent to notifications &amp; email)</label>
                                            <textarea id="ci-sup-reply-{{ $ticket->id }}" name="customer_reply" rows="3" placeholder="Write a reply to the customer...">{{ $isTargetTicket ? old('customer_reply', $ticket->customer_reply) : $ticket->customer_reply }}</textarea>
                                        </div>
                                        <label class="ci-checkbox-row" for="ci-sup-notify-{{ $ticket->id }}">
                                            <input id="ci-sup-notify-{{ $ticket->id }}" type="checkbox" name="notify_customer" value="1" checked>
                                            <span>Notify customer when reply is saved</span>
                                        </label>
                                    @endif

                                    <div class="ci-field">
                                        <label for="ci-sup-note-{{ $ticket->id }}">Internal staff note</label>
                                        <textarea id="ci-sup-note-{{ $ticket->id }}" name="admin_note" rows="2" placeholder="Private internal notes...">{{ $isTargetTicket ? old('admin_note', $ticket->admin_note) : $ticket->admin_note }}</textarea>
                                    </div>

                                    @if($isTargetTicket && $errors->any())
                                        <div class="ci-inline-error">{{ $errors->first() }}</div>
                                    @endif

                                    <div class="ci-btn-row">
                                        <button type="submit" name="action" value="update" class="ci-btn ci-btn--primary">Update ticket</button>
                                        <button type="submit" name="action" value="delete" class="ci-btn ci-btn--danger" onclick="return confirm('Delete this support ticket permanently?')">Delete</button>
                                    </div>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if($tab === 'support' && $supportRequests->hasPages())
                    <div class="ci-pagination">{{ $supportRequests->links() }}</div>
                @endif
            @endif
        </section>
    @endif

    {{-- Section 2: Product Questions --}}
    @if($tab === 'all' || $tab === 'questions')
        <section class="ci-section" aria-label="Product questions">
            <div class="ci-section-head">
                <h2><i class="icon-question-sign" aria-hidden="true"></i> Product Questions ({{ $tab === 'questions' ? number_format($questions->total()) : number_format($questions->count()) }})</h2>
                @if($tab === 'all' && $counts['questions_total'] > 15)
                    <a class="ci-section-head-link" href="{{ url('/customer-inbox?tab=questions') }}">View all {{ number_format($counts['questions_total']) }} questions</a>
                @endif
            </div>

            @if($questions->isEmpty())
                <div class="ci-empty">No product questions match the current filter.</div>
            @else
                <div class="ci-card-list">
                    @foreach($questions as $question)
                        @php
                            $hasAnswer = trim((string) $question->answer) !== '';
                            $qBadgeClass = $question->is_approved ? 'ci-badge--published' : ($hasAnswer ? 'ci-badge--hidden' : 'ci-badge--pending');
                            $qBadgeText = $question->is_approved ? 'Answered & Live' : ($hasAnswer ? 'Hidden' : 'Awaiting Answer');
                            $productExists = !empty($question->product_name) && empty($question->product_deleted_at);
                            $isTargetQ = old('item_ref') === 'question-'.$question->id;
                        @endphp
                        <article class="ci-card">
                            <div class="ci-card-main">
                                <div class="ci-card-meta-row">
                                    <span class="ci-badge {{ $qBadgeClass }}">{{ $qBadgeText }}</span>
                                    @if(!empty($question->created_at))
                                        <span class="ci-timestamp">Asked {{ date('M j, Y g:i A', strtotime($question->created_at)) }}</span>
                                    @endif
                                    @if(!empty($question->answered_at))
                                        <span class="ci-timestamp">· Answered {{ date('M j, Y', strtotime($question->answered_at)) }}</span>
                                    @endif
                                </div>

                                <h3 class="ci-item-title">
                                    @if($productExists)
                                        <a href="{{ url('/product-details/'.$question->product_id) }}" target="_blank" rel="noopener noreferrer">{{ $question->product_name }}</a>
                                    @else
                                        <span>{{ $question->product_name ?: 'Product #'.$question->product_id }} (Unavailable)</span>
                                    @endif
                                </h3>

                                <div class="ci-customer-meta">
                                    <span><strong>{{ $question->customer_name }}</strong></span>
                                    @if(!empty($question->email))
                                        <a href="mailto:{{ $question->email }}">{{ $question->email }}</a>
                                    @endif
                                    @if($canManageCatalog && $productExists)
                                        <a href="{{ url('/edit-product/'.$question->product_id) }}">Edit product</a>
                                    @endif
                                </div>

                                <div class="ci-body-box">{{ $question->question }}</div>
                            </div>

                            <div class="ci-card-side">
                                <form class="ci-form" method="post" action="{{ url('/question/'.$question->id.'/answer') }}">
                                    {{ csrf_field() }}
                                    <input type="hidden" name="return_query" value="{{ $returnQuery }}">
                                    <input type="hidden" name="item_ref" value="question-{{ $question->id }}">

                                    <div class="ci-field">
                                        <label for="ci-q-answer-{{ $question->id }}">Public storefront answer</label>
                                        <textarea id="ci-q-answer-{{ $question->id }}" name="answer" rows="3" placeholder="Write the public answer shown on the product page...">{{ $isTargetQ ? old('answer', $question->answer) : $question->answer }}</textarea>
                                    </div>

                                    @if($isTargetQ && $errors->any())
                                        <div class="ci-inline-error">{{ $errors->first() }}</div>
                                    @endif

                                    <div class="ci-btn-row">
                                        <button type="submit" name="action" value="answer" class="ci-btn ci-btn--primary">Publish answer</button>
                                        @if($question->is_approved)
                                            <button type="submit" name="action" value="hide" class="ci-btn ci-btn--neutral">Hide</button>
                                        @elseif($hasAnswer)
                                            <button type="submit" name="action" value="publish" class="ci-btn ci-btn--approve">Republish</button>
                                        @endif
                                        <button type="submit" name="action" value="delete" class="ci-btn ci-btn--danger" onclick="return confirm('Delete this question?')">Delete</button>
                                    </div>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if($tab === 'questions' && $questions->hasPages())
                    <div class="ci-pagination">{{ $questions->links() }}</div>
                @endif
            @endif
        </section>
    @endif

    {{-- Section 3: Product Reviews --}}
    @if($tab === 'all' || $tab === 'reviews')
        <section class="ci-section" aria-label="Product reviews">
            <div class="ci-section-head">
                <h2><i class="icon-star" aria-hidden="true"></i> Product Reviews ({{ $tab === 'reviews' ? number_format($reviews->total()) : number_format($reviews->count()) }})</h2>
                @if($tab === 'all' && $counts['reviews_total'] > 15)
                    <a class="ci-section-head-link" href="{{ url('/customer-inbox?tab=reviews') }}">View all {{ number_format($counts['reviews_total']) }} reviews</a>
                @endif
            </div>

            @if($reviews->isEmpty())
                <div class="ci-empty">No product reviews match the current filter.</div>
            @else
                <div class="ci-card-list">
                    @foreach($reviews as $review)
                        @php $productExists = !empty($review->product_name) && empty($review->product_deleted_at); @endphp
                        <article class="ci-card">
                            <div class="ci-card-main">
                                <div class="ci-card-meta-row">
                                    <span class="ci-badge {{ $review->is_approved ? 'ci-badge--published' : 'ci-badge--pending' }}">
                                        {{ $review->is_approved ? 'Published' : 'Pending' }}
                                    </span>
                                    <span class="ci-badge ci-badge--rating">{{ (int) $review->rating }}/5 ★</span>
                                    @if(!empty($review->created_at))
                                        <span class="ci-timestamp">Submitted {{ date('M j, Y g:i A', strtotime($review->created_at)) }}</span>
                                    @endif
                                </div>

                                <h3 class="ci-item-title">
                                    @if($productExists)
                                        <a href="{{ url('/product-details/'.$review->product_id) }}" target="_blank" rel="noopener noreferrer">{{ $review->product_name }}</a>
                                    @else
                                        <span>{{ $review->product_name ?: 'Product #'.$review->product_id }} (Unavailable)</span>
                                    @endif
                                </h3>

                                <div class="ci-customer-meta">
                                    <span><strong>{{ $review->customer_name }}</strong></span>
                                    @if(!empty($review->email))
                                        <a href="mailto:{{ $review->email }}">{{ $review->email }}</a>
                                    @endif
                                    @if($canManageCatalog && $productExists)
                                        <a href="{{ url('/edit-product/'.$review->product_id) }}">Edit product</a>
                                    @endif
                                </div>

                                <div class="ci-body-box">{{ $review->review }}</div>
                            </div>

                            <div class="ci-card-side">
                                <form class="ci-form" method="post" action="{{ url('/review/'.$review->id.'/moderate') }}">
                                    {{ csrf_field() }}
                                    <input type="hidden" name="return_query" value="{{ $returnQuery }}">
                                    <div class="ci-btn-row">
                                        @if(!$review->is_approved)
                                            <button type="submit" name="action" value="approve" class="ci-btn ci-btn--approve">Approve &amp; Publish</button>
                                        @else
                                            <button type="submit" name="action" value="hide" class="ci-btn ci-btn--neutral">Hide Review</button>
                                        @endif
                                        <button type="submit" name="action" value="delete" class="ci-btn ci-btn--danger" onclick="return confirm('Delete this review permanently?')">Delete</button>
                                    </div>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if($tab === 'reviews' && $reviews->hasPages())
                    <div class="ci-pagination">{{ $reviews->links() }}</div>
                @endif
            @endif
        </section>
    @endif
</main>
@endsection
