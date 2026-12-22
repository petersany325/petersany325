<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('interns')) {
            Schema::table('interns', function (Blueprint $table) {
                if (! Schema::hasColumn('interns', 'promotion_status')) {
                    $table->string('promotion_status', 20)->default('none')->after('is_active');
                }
                if (! Schema::hasColumn('interns', 'promotion_role')) {
                    $table->string('promotion_role', 30)->nullable()->after('promotion_status');
                }
                if (! Schema::hasColumn('interns', 'promotion_percent')) {
                    $table->unsignedTinyInteger('promotion_percent')->nullable()->after('promotion_role');
                }
                if (! Schema::hasColumn('interns', 'promotion_salary')) {
                    $table->unsignedBigInteger('promotion_salary')->nullable()->after('promotion_percent');
                }
                if (! Schema::hasColumn('interns', 'promotion_requested_by')) {
                    $table->unsignedBigInteger('promotion_requested_by')->nullable()->after('promotion_salary');
                }
                if (! Schema::hasColumn('interns', 'promotion_requested_at')) {
                    $table->timestamp('promotion_requested_at')->nullable()->after('promotion_requested_by');
                }
                if (! Schema::hasColumn('interns', 'promotion_approved_by')) {
                    $table->unsignedBigInteger('promotion_approved_by')->nullable()->after('promotion_requested_at');
                }
                if (! Schema::hasColumn('interns', 'promotion_approved_at')) {
                    $table->timestamp('promotion_approved_at')->nullable()->after('promotion_approved_by');
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'work_percent')) {
                    $table->unsignedTinyInteger('work_percent')->default(0)->after('role');
                }
                if (! Schema::hasColumn('users', 'monthly_salary')) {
                    $table->unsignedBigInteger('monthly_salary')->default(0)->after('work_percent');
                }
            });
        }

        if (Schema::hasTable('technicians') && ! Schema::hasColumn('technicians', 'monthly_salary')) {
            Schema::table('technicians', function (Blueprint $table) {
                $table->unsignedBigInteger('monthly_salary')->default(0)->after('commission_percent');
            });
        }

        if (
            Schema::hasTable('users')
            && Schema::hasColumn('users', 'work_percent')
            && Schema::hasTable('technicians')
        ) {
            $cards = DB::table('technicians')
                ->join('users', 'users.id', '=', 'technicians.user_id')
                ->where('technicians.is_active', true)
                ->where('users.role', 'technician')
                ->where('technicians.commission_percent', '>', 0)
                ->get(['technicians.user_id', 'technicians.commission_percent']);

            foreach ($cards as $card) {
                DB::table('users')
                    ->where('id', $card->user_id)
                    ->where('role', 'technician')
                    ->where('work_percent', 0)
                    ->update(['work_percent' => (int) $card->commission_percent]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('interns')) {
            Schema::table('interns', function (Blueprint $table) {
                foreach ([
                    'promotion_status', 'promotion_role', 'promotion_percent', 'promotion_salary',
                    'promotion_requested_by', 'promotion_requested_at', 'promotion_approved_by', 'promotion_approved_at',
                ] as $column) {
                    if (Schema::hasColumn('interns', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                foreach (['work_percent', 'monthly_salary'] as $column) {
                    if (Schema::hasColumn('users', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('technicians') && Schema::hasColumn('technicians', 'monthly_salary')) {
            Schema::table('technicians', function (Blueprint $table) {
                $table->dropColumn('monthly_salary');
            });
        }
    }
};
