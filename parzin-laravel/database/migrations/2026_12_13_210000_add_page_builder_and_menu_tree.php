<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            if (! Schema::hasColumn('pages', 'blocks')) {
                $table->json('blocks')->nullable()->after('body');
            }
            if (! Schema::hasColumn('pages', 'excerpt')) {
                $table->string('excerpt', 500)->nullable()->after('title');
            }
        });

        Schema::table('menus', function (Blueprint $table) {
            if (! Schema::hasColumn('menus', 'parent_id')) {
                $table->foreignId('parent_id')->nullable()->after('id')->constrained('menus')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            if (Schema::hasColumn('menus', 'parent_id')) {
                $table->dropConstrainedForeignId('parent_id');
            }
        });

        Schema::table('pages', function (Blueprint $table) {
            if (Schema::hasColumn('pages', 'blocks')) {
                $table->dropColumn('blocks');
            }
            if (Schema::hasColumn('pages', 'excerpt')) {
                $table->dropColumn('excerpt');
            }
        });
    }
};
