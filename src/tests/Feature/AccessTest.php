<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_pages_and_actions_require_login(): void
    {
        foreach (['/', '/attendance', '/users/1'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
        foreach (['/attendance/start', '/attendance/end', '/break/start', '/break/end', '/logout'] as $path) {
            $this->post($path)->assertRedirect('/login');
        }
    }

    public function test_registration_and_login_never_accept_an_admin_flag_or_store_plaintext(): void
    {
        $email = 'member@example.test';
        $password = 'synthetic-demo';
        $this->post('/register', [
            'name' => 'テスト社員', 'email' => $email, 'password' => $password,
            'password_confirmation' => $password, 'is_admin' => true,
        ])->assertRedirect('/login');
        $user = User::sole();
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertGuest();

        $this->from('/login')->post('/login', ['email' => $email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email')->assertSessionHasInput('email', $email);
        $this->assertNull(session()->getOldInput('password'));
        $this->post('/login', compact('email', 'password'))->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->get('/register')->assertRedirect('/');
        $this->withSession(['private' => 'discard'])->post('/logout')
            ->assertRedirect('/login')->assertSessionMissing('private');
        $this->assertGuest();
    }

    public function test_invalid_input_is_rejected_with_japanese_validation(): void
    {
        $this->post('/register', ['email' => 'bad', 'password' => 'short'])
            ->assertSessionHasErrors([
                'name' => '名前を入力してください。',
                'email' => 'メールアドレスの形式を確認してください。',
                'password' => 'パスワードは8文字以上で入力してください。',
            ]);
        $this->post('/login', ['email' => [], 'password' => []])->assertSessionHasErrors(['email', 'password']);
        $this->actingAs(User::factory()->create())->from('/attendance')
            ->get('/attendance?date=2026-02-29')
            ->assertRedirect('/attendance')->assertSessionHasErrors('date');
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $data = ['email' => 'member@example.test', 'password' => 'incorrect'];
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', $data)->assertSessionHasErrors('email');
        }
        $this->post('/login', $data)->assertTooManyRequests()->assertSee('しばらくお待ちください');
    }

    public function test_employees_can_only_read_and_punch_their_own_time(): void
    {
        $self = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($other)->post('/attendance/start');
        $this->actingAs($self)->get('/users')
            ->assertViewHas('users', fn ($users) => $users->pluck('id')->all() === [$self->id]);
        $this->get('/users/'.$other->id)->assertNotFound();
        $this->get('/attendance')->assertViewHas('attendances', fn ($rows) => $rows->isEmpty());
        $this->post('/attendance/end', ['user_id' => $other->id])->assertSessionHas('error');
        $this->post('/attendance/start', ['user_id' => $other->id])->assertSessionHas('success');
        $this->assertDatabaseHas('attendances', ['user_id' => $other->id, 'end_time' => null]);
        $this->assertDatabaseHas('attendances', ['user_id' => $self->id]);
    }

    public function test_admin_daily_pagination_keeps_dates_and_has_stable_order(): void
    {
        $day = CarbonImmutable::parse('2026-02-17 09:00:00');
        $employees = User::factory()->count(6)->create();
        foreach ($employees as $user) {
            $user->attendances()->create(['work_date' => $day, 'start_time' => $day]);
        }
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/attendance?date=2026-02-17')->assertOk()
            ->assertViewHas('attendances', fn ($rows) =>
                $rows->count() === 5 && $rows->total() === 6 && str_contains($rows->nextPageUrl(), 'date=2026-02-17'));
        $this->get('/attendance?date=2026-02-17&page=2')->assertOk()
            ->assertViewHas('attendances', fn ($rows) => $rows->sole()->user->is($employees->last()));
        $this->get('/users')->assertOk()->assertViewHas('users', fn ($users) => $users->total() === 7);
    }

    public function test_history_reads_breaks_in_one_query_for_ten_days(): void
    {
        $user = User::factory()->create();
        $day = CarbonImmutable::parse('2026-12-11 09:00:00');
        for ($i = 0; $i < 11; $i++) {
            $start = $day->subDays($i);
            $shift = $user->attendances()->create([
                'work_date' => $start, 'start_time' => $start, 'end_time' => $start->addHours(9),
            ]);
            $shift->breaktimes()->create(['start_time' => '12:00:00', 'end_time' => '13:00:00']);
        }
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        DB::enableQueryLog();
        $this->get('/users/'.$user->id)->assertOk()->assertViewHas('attendances', fn ($rows) =>
            $rows->count() === 10 && $rows->first()->work_date->isSameDay($day)
            && $rows->every(fn ($row) => $row->work_time === '08:00:00'));
        $queries = collect(DB::getQueryLog())->pluck('query');
        $this->assertCount(1, $queries->filter(fn ($sql) => str_contains($sql, 'breaktimes')));
        $this->assertCount(2, $queries->filter(fn ($sql) => str_contains($sql, 'attendances')));
    }
}
