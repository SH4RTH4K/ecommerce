<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('abandoned_carts')) {
            return;
        }

        Schema::table('abandoned_carts', function (Blueprint $table) {
            if (! Schema::hasColumn('abandoned_carts', 'order_id')) {
                $table->unsignedInteger('order_id')->nullable()->after('user_id')->index();
            }
            if (! Schema::hasColumn('abandoned_carts', 'converted_at')) {
                $table->timestamp('converted_at')->nullable()->after('recovered_at');
            }
            if (! Schema::hasColumn('abandoned_carts', 'reminder_count')) {
                $table->unsignedTinyInteger('reminder_count')->default(0)->after('email_status');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('abandoned_carts')) {
            return;
        }

        Schema::table('abandoned_carts', function (Blueprint $table) {
            $drop = [];
            foreach (['order_id', 'converted_at', 'reminder_count'] as $col) {
                if (Schema::hasColumn('abandoned_carts', $col)) {
                    $drop[] = $col;
                }
            }
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
