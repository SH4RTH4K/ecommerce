<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class CustomerInboxService
{
    public const VALID_TABS = ['all', 'support', 'questions', 'reviews'];

    public const SUPPORT_STATUSES = ['new', 'in_progress', 'resolved', 'closed', 'spam'];

    /**
     * Per-request cache of schema checks.
     *
     * @var array<string, bool>
     */
    private $schemaCache = [];

    /**
     * Build the filtered, paginated, and counted dataset for /customer-inbox.
     */
    public function buildInboxData(Request $request, array $permissions): array
    {
        $tab = (string) $request->query('tab', 'all');
        if (! in_array($tab, self::VALID_TABS, true)) {
            $tab = 'all';
        }

        $status = trim((string) $request->query('status', ''));
        $rating = $request->filled('rating') ? (int) $request->query('rating') : null;
        if ($rating !== null && ($rating < 1 || $rating > 5)) {
            $rating = null;
        }
        $search = trim((string) $request->query('q', ''));

        $counts = $this->summaryCounts($permissions);

        $supportRequests = collect();
        $questions = collect();
        $reviews = collect();

        if ($tab === 'all' || $tab === 'support') {
            $query = $this->supportQuery($status, $search);
            $supportRequests = $tab === 'support'
                ? $query->paginate(15)->appends($request->query())
                : $query->limit(15)->get();
        }

        if ($tab === 'all' || $tab === 'questions') {
            $query = $this->questionsQuery($status, $search);
            $questions = $tab === 'questions'
                ? $query->paginate(15)->appends($request->query())
                : $query->limit(15)->get();
        }

        if ($tab === 'all' || $tab === 'reviews') {
            $query = $this->reviewsQuery($status, $rating, $search);
            $reviews = $tab === 'reviews'
                ? $query->paginate(15)->appends($request->query())
                : $query->limit(15)->get();
        }

        return [
            'tab' => $tab,
            'filters' => [
                'tab' => $tab,
                'status' => $status,
                'rating' => $rating,
                'q' => $search,
            ],
            'counts' => $counts,
            'supportRequests' => $supportRequests,
            'questions' => $questions,
            'reviews' => $reviews,
            'hasSupportReplyColumns' => $this->hasColumn('support_requests', 'customer_reply'),
            'canManageOrders' => in_array('orders', $permissions, true),
            'canManageCatalog' => in_array('catalog', $permissions, true),
            'canManageClaims' => in_array('customers', $permissions, true),
        ];
    }

    /**
     * Collect live queue counts across customer care channels.
     */
    public function summaryCounts(array $permissions): array
    {
        $supportOpen = $this->hasTable('support_requests')
            ? (int) DB::table('support_requests')->whereIn('status', ['new', 'in_progress'])->count()
            : 0;
        $supportTotal = $this->hasTable('support_requests')
            ? (int) DB::table('support_requests')->count()
            : 0;

        $questionsPending = $this->hasTable('product_questions')
            ? (int) DB::table('product_questions')->where('is_approved', 0)->count()
            : 0;
        $questionsTotal = $this->hasTable('product_questions')
            ? (int) DB::table('product_questions')->count()
            : 0;

        $reviewsPending = $this->hasTable('product_reviews')
            ? (int) DB::table('product_reviews')->where('is_approved', 0)->count()
            : 0;
        $reviewsTotal = $this->hasTable('product_reviews')
            ? (int) DB::table('product_reviews')->count()
            : 0;

        $openClaims = (in_array('customers', $permissions, true) && $this->hasTable('service_claims'))
            ? (int) DB::table('service_claims')->whereNotIn('status', ['completed', 'rejected'])->count()
            : 0;

        return [
            'support_open' => $supportOpen,
            'support_total' => $supportTotal,
            'questions_pending' => $questionsPending,
            'questions_total' => $questionsTotal,
            'reviews_pending' => $reviewsPending,
            'reviews_total' => $reviewsTotal,
            'total_attention' => $supportOpen + $questionsPending + $reviewsPending,
            'open_claims' => $openClaims,
        ];
    }

    /**
     * Moderate a submitted product review.
     */
    public function moderateReview(int $id, string $action): array
    {
        $review = DB::table('product_reviews')->where('id', $id)->first();
        if (! $review) {
            return ['ok' => false, 'message' => 'Review not found.'];
        }

        if ($action === 'delete') {
            DB::table('product_reviews')->where('id', $id)->delete();

            return ['ok' => true, 'message' => 'Review deleted.'];
        }

        $approved = $action === 'approve' ? 1 : 0;
        DB::table('product_reviews')->where('id', $id)->update([
            'is_approved' => $approved,
            'updated_at' => now(),
        ]);

        return ['ok' => true, 'message' => $approved ? 'Review approved and published.' : 'Review hidden from storefront.'];
    }

    /**
     * Answer, publish, hide, or delete a customer product question and notify the customer on reply.
     */
    public function answerQuestion(int $id, string $action, ?string $answer): array
    {
        $question = DB::table('product_questions as q')
            ->leftJoin('product as p', 'p.id', '=', 'q.product_id')
            ->where('q.id', $id)
            ->select('q.*', 'p.product_name')
            ->first();

        if (! $question) {
            return ['ok' => false, 'message' => 'Product question not found.'];
        }

        if ($action === 'delete') {
            DB::table('product_questions')->where('id', $id)->delete();

            return ['ok' => true, 'message' => 'Question deleted.'];
        }

        if ($action === 'hide') {
            DB::table('product_questions')->where('id', $id)->update([
                'is_approved' => 0,
                'updated_at' => now(),
            ]);

            return ['ok' => true, 'message' => 'Question hidden from storefront.'];
        }

        if ($action === 'publish') {
            if (trim((string) $question->answer) === '') {
                return ['ok' => false, 'message' => 'Add an answer before publishing this question.'];
            }

            DB::table('product_questions')->where('id', $id)->update([
                'is_approved' => 1,
                'updated_at' => now(),
            ]);

            return ['ok' => true, 'message' => 'Question published to storefront.'];
        }

        $cleanAnswer = trim((string) $answer);
        $wasUnanswered = trim((string) $question->answer) === '' || $question->answer !== $cleanAnswer;

        DB::table('product_questions')->where('id', $id)->update([
            'answer' => $cleanAnswer,
            'is_approved' => 1,
            'answered_at' => now(),
            'updated_at' => now(),
        ]);

        $notified = false;
        if ($wasUnanswered && ($question->user_id || $question->email)) {
            $productTitle = $question->product_name ?: 'Product #'.$question->product_id;
            $notified = $this->notifyCustomer(
                $question->user_id ? (int) $question->user_id : null,
                $question->email ?: null,
                'Your question about '.$productTitle.' was answered',
                "Your question:\n".trim((string) $question->question)."\n\nOur answer:\n".$cleanAnswer,
                $question->product_id ? url('/product-details/'.$question->product_id) : null
            );
        }

        return [
            'ok' => true,
            'message' => $notified
                ? 'Question answered, published, and customer notified.'
                : 'Question answered and published.',
        ];
    }

    /**
     * Update a support request's workflow status, notes, optional reply, and notify customer if replied.
     */
    public function updateSupportRequest(int $id, array $payload, ?string $adminName): array
    {
        $ticket = DB::table('support_requests')->where('id', $id)->first();
        if (! $ticket) {
            return ['ok' => false, 'message' => 'Support request not found.'];
        }

        if (($payload['action'] ?? 'update') === 'delete') {
            DB::table('support_requests')->where('id', $id)->delete();

            return ['ok' => true, 'message' => 'Support ticket deleted.'];
        }

        $status = (string) $payload['status'];
        $adminNote = isset($payload['admin_note']) ? trim((string) $payload['admin_note']) : null;
        $reply = isset($payload['customer_reply']) ? trim((string) $payload['customer_reply']) : null;
        $shouldNotify = ! empty($payload['notify_customer']);

        $update = [
            'status' => $status,
            'admin_note' => $adminNote !== '' ? $adminNote : null,
            'updated_at' => now(),
        ];

        $hasReplyColumns = $this->hasColumn('support_requests', 'customer_reply');
        $replyChanged = false;
        if ($hasReplyColumns && $reply !== null && $reply !== '') {
            $replyChanged = $reply !== trim((string) ($ticket->customer_reply ?? ''));
            $update['customer_reply'] = $reply;
            if ($replyChanged || empty($ticket->replied_at)) {
                $update['replied_at'] = now();
                $update['replied_by'] = $adminName ?: 'Administrator';
            }
        }

        DB::table('support_requests')->where('id', $id)->update($update);

        $notified = false;
        if ($reply !== null && $reply !== '' && ($shouldNotify || $replyChanged)) {
            $notified = $this->notifyCustomer(
                $ticket->user_id ? (int) $ticket->user_id : null,
                $ticket->email ?: null,
                'Support update: '.$ticket->subject,
                'Status: '.ucwords(str_replace('_', ' ', $status))."\n\n".$reply,
                url('/contact-us')
            );
        }

        return [
            'ok' => true,
            'message' => $notified
                ? 'Support request updated and customer notified.'
                : 'Support request updated.',
        ];
    }

    /**
     * Record a new administrator inbox alert when a customer submits feedback or support online.
     */
    public function notifyAdminNewSubmission(string $title, string $message, string $url): void
    {
        if (! $this->hasTable('store_notifications')) {
            return;
        }

        try {
            DB::table('store_notifications')->insert([
                'recipient_type' => 'admin',
                'user_id' => null,
                'order_id' => null,
                'email' => null,
                'title' => substr($title, 0, 250),
                'message' => $message,
                'action_url' => $url,
                'email_status' => 'not_requested',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Storefront customer submission must succeed even if alert creation fails.
        }
    }

    /**
     * Extract clean filter query parameters for preserving tab/search state across form POSTs.
     */
    public function returnRedirectUrl(Request $request): string
    {
        $raw = (string) $request->input('return_query', '');
        if ($raw === '') {
            return url('/customer-inbox');
        }

        parse_str(ltrim($raw, '?'), $parsed);
        $allowed = [];

        if (! empty($parsed['tab']) && in_array($parsed['tab'], self::VALID_TABS, true)) {
            $allowed['tab'] = $parsed['tab'];
        }
        if (isset($parsed['status']) && is_string($parsed['status']) && trim($parsed['status']) !== '') {
            $allowed['status'] = trim($parsed['status']);
        }
        if (isset($parsed['rating']) && is_numeric($parsed['rating'])) {
            $r = (int) $parsed['rating'];
            if ($r >= 1 && $r <= 5) {
                $allowed['rating'] = $r;
            }
        }
        if (isset($parsed['q']) && is_string($parsed['q']) && trim($parsed['q']) !== '') {
            $allowed['q'] = trim($parsed['q']);
        }
        if (isset($parsed['page']) && is_numeric($parsed['page']) && (int) $parsed['page'] > 1) {
            $allowed['page'] = (int) $parsed['page'];
        }

        return empty($allowed)
            ? url('/customer-inbox')
            : url('/customer-inbox?'.http_build_query($allowed));
    }

    private function supportQuery(string $status, string $search)
    {
        $query = DB::table('support_requests');

        if ($status === 'attention' || $status === 'open') {
            $query->whereIn('status', ['new', 'in_progress']);
        } elseif ($status === 'pending') {
            $query->where('status', 'new');
        } elseif (in_array($status, self::SUPPORT_STATUSES, true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('customer_name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('subject', 'like', $term)
                    ->orWhere('order_number', 'like', $term)
                    ->orWhere('message', 'like', $term);
            });
        }

        return $query->latest('created_at')->latest('id');
    }

    private function questionsQuery(string $status, string $search)
    {
        $query = DB::table('product_questions as q')
            ->leftJoin('product as p', 'p.id', '=', 'q.product_id')
            ->select(
                'q.*',
                'p.product_name',
                'p.deleted_at as product_deleted_at',
                'p.publication_status as product_published'
            );

        if ($status === 'attention' || $status === 'pending') {
            $query->where('q.is_approved', 0);
        } elseif ($status === 'unanswered') {
            $query->where(function ($w) {
                $w->whereNull('q.answer')->orWhere('q.answer', '');
            });
        } elseif ($status === 'published') {
            $query->where('q.is_approved', 1);
        } elseif ($status === 'hidden') {
            $query->where('q.is_approved', 0)->whereNotNull('q.answer')->where('q.answer', '<>', '');
        }

        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('q.customer_name', 'like', $term)
                    ->orWhere('q.email', 'like', $term)
                    ->orWhere('q.question', 'like', $term)
                    ->orWhere('q.answer', 'like', $term)
                    ->orWhere('p.product_name', 'like', $term);
            });
        }

        return $query->latest('q.created_at')->latest('q.id');
    }

    private function reviewsQuery(string $status, ?int $rating, string $search)
    {
        $query = DB::table('product_reviews as r')
            ->leftJoin('product as p', 'p.id', '=', 'r.product_id')
            ->select(
                'r.*',
                'p.product_name',
                'p.deleted_at as product_deleted_at',
                'p.publication_status as product_published'
            );

        if ($status === 'attention' || $status === 'pending') {
            $query->where('r.is_approved', 0);
        } elseif ($status === 'published') {
            $query->where('r.is_approved', 1);
        }

        if ($rating !== null) {
            $query->where('r.rating', $rating);
        }

        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('r.customer_name', 'like', $term)
                    ->orWhere('r.email', 'like', $term)
                    ->orWhere('r.review', 'like', $term)
                    ->orWhere('p.product_name', 'like', $term);
            });
        }

        return $query->latest('r.created_at')->latest('r.id');
    }

    private function notifyCustomer(?int $userId, ?string $email, string $title, string $message, ?string $actionUrl = null): bool
    {
        if (! $this->hasTable('store_notifications')) {
            return false;
        }

        $cleanEmail = $email ? trim($email) : null;
        if (! $userId && ! $cleanEmail) {
            return false;
        }

        $notificationId = DB::table('store_notifications')->insertGetId([
            'recipient_type' => 'customer',
            'user_id' => $userId,
            'order_id' => null,
            'email' => $cleanEmail,
            'title' => substr($title, 0, 250),
            'message' => $message,
            'action_url' => $actionUrl,
            'email_status' => 'not_configured',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($cleanEmail && config('mail.username')) {
            try {
                Mail::raw($message, function ($mail) use ($cleanEmail, $title) {
                    $mail->to($cleanEmail)->subject($title);
                });
                DB::table('store_notifications')->where('id', $notificationId)->update([
                    'email_status' => 'sent',
                    'updated_at' => now(),
                ]);
            } catch (\Throwable $e) {
                DB::table('store_notifications')->where('id', $notificationId)->update([
                    'email_status' => 'failed',
                    'email_error' => substr($e->getMessage(), 0, 1000),
                    'updated_at' => now(),
                ]);
            }
        }

        return true;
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
