<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TimeClockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:00:00'));
        $this->actingAs(User::factory()->create());
    }

    public function test_transitions_and_net_duration_include_only_finished_breaks(): void
    {
        $this->get('/')->assertViewHas('state', 'idle')->assertViewHas('canStart', true);
        foreach (['attendance/end', 'break/start', 'break/end'] as $action) {
            $this->post('/'.$action)->assertSessionHas('error');
        }
        $this->post('/attendance/start')->assertSessionHas('success');
        $this->post('/attendance/start')->assertSessionHas('error');
        $this->post('/break/end')->assertSessionHas('error');
        $this->get('/')->assertViewHas('state', 'working')->assertViewHas('canEnd', true);
        $this->travel(3)->hours();
        $this->post('/break/start')->assertSessionHas('success');
        $this->post('/break/start')->assertSessionHas('error');
        $this->post('/attendance/end')->assertSessionHas('error');
        $this->get('/')->assertViewHas('state', 'break')->assertViewHas('canEnd', false)
            ->assertViewHas('canBreakEnd', true);
        $this->assertDatabaseCount('breaktimes', 1);
        $this->travel(45)->minutes();
        $this->post('/break/end')->assertSessionHas('success');
        $this->post('/break/end')->assertSessionHas('error');
        $this->travel(2)->hours();
        $this->post('/break/start')->assertSessionHas('success');
        $this->travel(905)->seconds();
        $open = Attendance::first();
        $this->assertSame('00:45:00', $open->total_break_time);
        $this->assertSame('-', $open->work_time);
        $this->post('/break/end')->assertSessionHas('success');
        $this->travel(3)->hours();
        $this->post('/attendance/end')->assertSessionHas('success');
        $this->post('/attendance/end')->assertSessionHas('error');
        $this->get('/')->assertViewHas('state', 'finished')->assertViewHas('canStart', false);
        $this->travel(3)->days();
        $saved = Attendance::with('breaktimes')->sole();
        $this->assertSame('2026-12-09 12:00:00', $saved->breaktimes[0]->start_time->toDateTimeString());
        $this->assertSame('01:00:05', $saved->total_break_time);
        $this->assertSame('08:00:00', $saved->work_time);
        $this->assertDatabaseCount('breaktimes', 2);
    }

    public function test_midnight_exposes_next_day_without_fabricating_end_times(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 23:59:58'));
        $this->post('/attendance/start');
        $this->post('/break/start');
        $this->travel(2)->seconds();
        $this->get('/')->assertViewHas('state', 'idle')->assertViewHas('hasUnclosedPrevious', true);
        $this->post('/break/end')->assertSessionHas('error');
        $this->post('/attendance/end')->assertSessionHas('error');
        $this->post('/attendance/start')->assertSessionHas('success');
        $this->assertDatabaseHas('attendances', ['work_date' => '2026-12-31', 'end_time' => null]);
        $this->assertDatabaseHas('breaktimes', ['end_time' => null]);
        $this->assertDatabaseHas('attendances', ['work_date' => '2027-01-01', 'start_time' => '2027-01-01 00:00:00']);
    }

    public function test_wrong_order_or_corrupt_legacy_data_never_produces_a_duration(): void
    {
        $this->post('/attendance/start');
        $this->travel(-1)->minutes();
        $this->post('/attendance/end')->assertSessionHas('error');
        $this->assertDatabaseHas('attendances', ['end_time' => null]);
        $shift = Attendance::sole();
        $shift->breaktimes()->create(['start_time' => '11:00:00', 'end_time' => '10:00:00']);
        $this->assertSame('invalid', $shift->state);
        $this->assertSame('-', $shift->total_break_time);
        $this->assertSame('-', $shift->work_time);
        $this->post('/break/start')->assertSessionHas('error');
    }

    public function test_database_rejects_two_attendances_for_same_day(): void
    {
        $this->post('/attendance/start');
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('attendances')->insert([
            'user_id' => auth()->id(), 'work_date' => '2026-12-09', 'start_time' => now(),
        ]);
    }

    public function test_database_rejects_overlapping_open_breaks(): void
    {
        $this->post('/attendance/start');
        $this->post('/break/start');
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('breaktimes')->insert(['attendance_id' => Attendance::sole()->id, 'start_time' => '12:10:00']);
    }
}
