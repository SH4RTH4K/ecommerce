<?php

namespace App\Console\Commands;

use App\Services\CartRecoveryService;
use Illuminate\Console\Command;

class SendAbandonedCartReminders extends Command
{
    protected $signature = 'cart:send-reminders
        {--idle=30 : Minimum minutes since last cart activity}
        {--limit=50 : Maximum number of carts to remind per run}
        {--dry-run : Report eligible carts without sending reminders}';

    protected $description = 'Send recovery reminder notifications for idle abandoned carts that have a contact email.';

    public function handle(CartRecoveryService $recovery): int
    {
        $idle = max(1, (int) $this->option('idle'));
        $limit = max(1, (int) $this->option('limit'));
        $dryRun = (bool) $this->option('dry-run');

        $summary = $recovery->remindEligible($idle, $limit, $dryRun);

        if ($dryRun) {
            $this->info(sprintf('[Dry Run] %d idle abandoned cart(s) eligible (idle >= %d min).', $summary['eligible'], $idle));

            return 0;
        }

        $this->info(sprintf(
            'Processed %d/%d eligible cart(s): sent=%d, not_configured=%d, failed=%d.',
            $summary['processed'],
            $summary['eligible'],
            $summary['sent'],
            $summary['not_configured'],
            $summary['failed']
        ));

        return 0;
    }
}
