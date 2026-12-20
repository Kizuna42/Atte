<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_form_labels_and_validation_survive_a_redirect(): void
    {
        $this->get('/login')->assertOk()->assertSee('for="email"', false)
            ->assertSee('autocomplete="current-password"', false);
        $this->get('/register')->assertOk()->assertSee('for="password_confirmation"', false);
        $this->followingRedirects()->from('/register')->post('/register', [
            'name' => 'テスト', 'email' => 'member@example.test', 'password' => 'never-return-this',
            'password_confirmation' => 'different',
        ])->assertOk()->assertSee('確認用パスワードが一致しません。')
            ->assertSee('aria-invalid="true"', false)->assertSee('member@example.test')
            ->assertDontSee('never-return-this');
    }

    public function test_only_valid_punches_are_offered_and_real_event_times_remain_visible(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:13:45'));
        $this->actingAs(User::factory()->create());
        $this->get('/')->assertOk()->assertSee('未出勤')->assertSee(route('attendance.start'))
            ->assertDontSee(route('attendance.end'));
        $this->post('/attendance/start');
        $this->travel(2)->hours();
        $this->get('/')->assertOk()->assertSee('勤務中')->assertSee('09:13:45')
            ->assertSee(route('break.start'))->assertSee(route('attendance.end'))->assertDontSee(route('attendance.start'));
        $this->post('/break/start');
        $this->travel(15)->minutes();
        $this->get('/')->assertOk()->assertSee('休憩中')->assertSee('11:13:45')
            ->assertSee(route('break.end'))->assertDontSee(route('attendance.end'));
        $this->post('/break/end');
        $this->travel(1)->hour();
        $this->post('/attendance/end');
        $this->get('/')->assertOk()->assertSee('退勤済み')->assertSee('03:00:00')
            ->assertSeeInOrder(['12:28:45', '11:28:45', '11:13:45', '09:13:45'])->assertDontSee(route('break.start'));
    }

    public function test_legacy_bookmark_and_unclosed_records_show_the_right_day(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 00:00:00'));
        $user = User::factory()->create();
        $user->attendances()->create(['work_date' => '2026-12-09', 'start_time' => '2026-12-09 09:00:00']);
        $this->actingAs($user)->get('/attendance?date=2026/12/09')
            ->assertOk()->assertSee('未退勤')->assertSee('09:00:00');
        $this->get('/users/'.$user->id)->assertOk()->assertSee('未退勤');
        $this->get('/')->assertOk()->assertSee('退勤の記録がありません')->assertSee('未出勤');
    }
}
