<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('partners')) {
            return;
        }

        Schema::table('partners', function (Blueprint $table) {
            if (! Schema::hasColumn('partners', 'manual_inactive')) {
                $table->boolean('manual_inactive')->default(false)->after('is_active');
            }
        });

        // License peers already hidden by sync stay eligible to return. Only non-network rows keep a local hide.
        if (Schema::hasColumn('partners', 'manual_inactive') && Schema::hasColumn('partners', 'source')) {
            DB::table('partners')
                ->where('is_active', false)
                ->where(function ($q) {
                    $q->whereNull('source')->orWhere('source', '!=', 'license');
                })
                ->update(['manual_inactive' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('partners') && Schema::hasColumn('partners', 'manual_inactive')) {
            Schema::table('partners', function (Blueprint $table) {
                $table->dropColumn('manual_inactive');
            });
        }
    }
};
