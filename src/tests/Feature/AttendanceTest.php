<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_list_requires_login(): void
    {
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_finished_day_cannot_restart(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->post('/attendance/start')->assertSessionHas('success');
        $this->post('/attendance/end')->assertSessionHas('success');
        $this->post('/attendance/start')->assertSessionHas('error');
        $this->assertDatabaseCount('attendances', 1);
    }
}
