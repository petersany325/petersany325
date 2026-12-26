<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('receptions')) {
            return;
        }

        Schema::table('receptions', function (Blueprint $table) {
            if (! Schema::hasColumn('receptions', 'partner_return_notified')) {
                $table->boolean('partner_return_notified')->default(false)->after('partner_returned_at');
            }
        });

        if (Schema::hasColumn('receptions', 'partner_return_notified')) {
            \Illuminate\Support\Facades\DB::table('receptions')
                ->where('partner_approval_status', 'returned_to_origin')
                ->update(['partner_return_notified' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('receptions') && Schema::hasColumn('receptions', 'partner_return_notified')) {
            Schema::table('receptions', function (Blueprint $table) {
                $table->dropColumn('partner_return_notified');
            });
        }
    }
};
