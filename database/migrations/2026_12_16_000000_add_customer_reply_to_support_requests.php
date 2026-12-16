<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('support_requests')) {
            return;
        }

        Schema::table('support_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('support_requests', 'customer_reply')) {
                $table->text('customer_reply')->nullable()->after('admin_note');
            }
            if (! Schema::hasColumn('support_requests', 'replied_at')) {
                $table->timestamp('replied_at')->nullable()->after('customer_reply');
            }
            if (! Schema::hasColumn('support_requests', 'replied_by')) {
                $table->string('replied_by')->nullable()->after('replied_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('support_requests')) {
            return;
        }

        Schema::table('support_requests', function (Blueprint $table) {
            $drop = [];
            foreach (['customer_reply', 'replied_at', 'replied_by'] as $column) {
                if (Schema::hasColumn('support_requests', $column)) {
                    $drop[] = $column;
                }
            }
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
