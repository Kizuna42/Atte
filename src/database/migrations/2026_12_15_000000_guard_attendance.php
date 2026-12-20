<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Check both invariants before the first DDL statement. MySQL implicitly commits DDL.
        if (DB::table('attendances')->select('user_id')
            ->groupBy('user_id', DB::raw('DATE(work_date)'))->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('同じ社員・日付の勤怠が複数あります。元の記録を確認し、重複を解消してから再実行してください。');
        }

        if (DB::table('breaktimes')->select('attendance_id')->whereNull('end_time')
            ->groupBy('attendance_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('同じ勤務に終了していない休憩が複数あります。元の記録を確認してから再実行してください。');
        }

        if (DB::getDriverName() === 'sqlite') {
            // Older SQLite rows may retain the time component of a DATE value.
            DB::statement('CREATE UNIQUE INDEX one_shift_per_day ON attendances(user_id, DATE(work_date))');
            DB::statement('CREATE UNIQUE INDEX one_active_break ON breaktimes(attendance_id) WHERE end_time IS NULL');
        } else {
            Schema::table('attendances', function (Blueprint $table) {
                $table->unique(['user_id', 'work_date'], 'one_shift_per_day');
            });
            Schema::table('breaktimes', function (Blueprint $table) {
                // A UNIQUE index accepts multiple NULLs for completed breaks.
                $table->unsignedBigInteger('active_shift')->nullable()
                    ->virtualAs('CASE WHEN end_time IS NULL THEN attendance_id ELSE NULL END')
                    ->unique('one_active_break');
            });
        }

        Schema::table('attendances', function (Blueprint $table) {
            $table->index(['work_date', 'start_time', 'id'], 'shifts_by_day');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });
    }

    public function down(): void
    {
        // MySQL may have discarded the implicit foreign key index after adding the unique one.
        if (DB::getDriverName() === 'mysql' && !Schema::hasIndex('attendances', ['user_id'])) {
            Schema::table('attendances', fn (Blueprint $table) => $table->index('user_id'));
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex('shifts_by_day');
            $table->dropUnique('one_shift_per_day');
        });
        Schema::table('breaktimes', function (Blueprint $table) {
            $table->dropUnique('one_active_break');
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropColumn('active_shift');
            }
        });
    }
};
