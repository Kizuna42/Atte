<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GrantAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_confirmed_employee_becomes_an_admin(): void
    {
        $other = User::factory()->create();
        $user = User::factory()->create();
        $this->artisan('atte:grant-admin', ['id' => (string) $user->id])
            ->expectsConfirmation("社員ID {$user->id} に全社員の勤怠を閲覧する権限を付与しますか？", 'yes')
            ->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);
        $this->assertFalse($other->fresh()->is_admin);
        $this->assertSame(2, $user->fresh()->visibleUsers()->count());
        $this->artisan('atte:grant-admin', ['id' => (string) $user->id])
            ->expectsOutput('既に管理者です。')->assertSuccessful();
        $this->assertSame(1, User::where('is_admin', true)->count());
    }

    public function test_bad_or_missing_id_and_declining_have_no_effect(): void
    {
        $user = User::factory()->create();
        foreach (['0', '1x', '01', '1.0', (string) ($user->id + 1), str_repeat('9', 30)] as $id) {
            $this->artisan('atte:grant-admin', ['id' => $id])->assertFailed();
        }
        $this->artisan('atte:grant-admin', ['id' => (string) $user->id])
            ->expectsConfirmation("社員ID {$user->id} に全社員の勤怠を閲覧する権限を付与しますか？", 'no')
            ->assertFailed();
        $this->assertFalse($user->fresh()->is_admin);
    }
}
