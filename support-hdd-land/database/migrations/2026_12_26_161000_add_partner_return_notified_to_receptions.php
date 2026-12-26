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
