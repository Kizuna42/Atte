<?php

namespace Tests\Feature;

use App\Models\Attendance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class LegacyMigrationTest extends TestCase
{
    private function importLegacyRows(): void
    {
        // Keep DDL away from the connection managed by RefreshDatabase.
        config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('legacy');
        foreach (glob(database_path('migrations/2024*.php')) as $file) {
            require_once $file;
        }
        (new \CreateAuthorsTable)->up();
        (new \CreateAttendancesTable)->up();
        (new \CreateBreaktimesTable)->up();
        DB::table('users')->insert([
            'id' => 7, 'name' => 'テスト', 'email' => 'legacy@example.test', 'password' => 'unchanged',
        ]);
        DB::table('attendances')->insert([
            'id' => 42, 'user_id' => 7, 'work_date' => '2024-12-01 00:00:00',
            'start_time' => '2024-12-01 09:00:00', 'end_time' => '2024-12-01 18:00:00',
        ]);
        DB::table('breaktimes')->insert([
            'attendance_id' => 42, 'start_time' => '12:00:00', 'end_time' => '13:00:00',
        ]);
    }

    public function test_upgrade_and_rollback_preserve_existing_rows(): void
    {
        $this->importLegacyRows();
        $upgrade = require database_path('migrations/2026_12_15_000000_guard_attendance.php');
        $upgrade->up();
        $this->assertDatabaseHas('users', ['id' => 7, 'is_admin' => false, 'password' => 'unchanged']);
        $this->assertSame('08:00:00', Attendance::findOrFail(42)->work_time);
        $upgrade->down();
        $this->assertFalse(Schema::hasColumn('users', 'is_admin'));
        $this->assertDatabaseHas('breaktimes', ['attendance_id' => 42, 'start_time' => '12:00:00']);
        $this->assertDatabaseHas('attendances', ['id' => 42, 'user_id' => 7]);
    }

    public function test_duplicate_days_stop_before_altering_or_dropping_any_record(): void
    {
        $this->importLegacyRows();
        DB::table('attendances')->insert([
            'user_id' => 7, 'work_date' => '2024-12-01', 'start_time' => '2024-12-01 19:00:00',
        ]);
        $upgrade = require database_path('migrations/2026_12_15_000000_guard_attendance.php');
        try {
            $upgrade->up();
            $this->fail('Duplicate rows must be reconciled before migration');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('同じ社員・日付', $error->getMessage());
        }
        $this->assertFalse(Schema::hasColumn('users', 'is_admin'));
        $this->assertDatabaseCount('attendances', 2);
    }
}
