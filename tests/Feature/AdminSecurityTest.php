<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_and_admin_login_pages_are_separate(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Campus Email');

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Admin Login');
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_student_cannot_access_admin_pages(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('admin.dashboard'))
            ->assertStatus(403);
    }

    public function test_student_credentials_cannot_be_used_on_admin_login(): void
    {
        $student = User::factory()->create(['email' => 'student@test.test']);

        $this->post(route('admin.login.submit'), [
            'email' => $student->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_login_only_through_admin_login(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@test.test']);

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'admin.login',
        ]);
    }

    public function test_registration_cannot_create_an_admin(): void
    {
        $this->post(route('register.submit'), [
            'name' => 'Fake Admin',
            'email' => 'fake@test.test',
            'student_id' => 'FAKE-001',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'admin',
            'is_verified' => true,
        ])->assertRedirect(route('onboarding'));

        $this->assertDatabaseHas('users', [
            'email' => 'fake@test.test',
            'role' => 'user',
            'is_verified' => false,
        ]);
    }

    public function test_only_admin_can_create_another_admin_and_it_is_logged(): void
    {
        $student = User::factory()->create(['email' => 'student2@test.test']);
        $admin = User::factory()->admin()->create(['email' => 'admin2@test.test']);

        $payload = [
            'name' => 'New Admin',
            'email' => 'new-admin@test.test',
            'student_id' => 'ADMIN-002',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ];

        $this->actingAs($student)
            ->post(route('admin.admins.store'), $payload)
            ->assertStatus(403);
        $this->assertDatabaseMissing('users', ['email' => 'new-admin@test.test']);

        $this->actingAs($admin)
            ->post(route('admin.admins.store'), $payload)
            ->assertRedirect(route('admin.users'));

        $this->assertDatabaseHas('users', [
            'email' => 'new-admin@test.test',
            'role' => 'admin',
            'is_verified' => true,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'admin.created',
        ]);
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'email' => 'nobody@test.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login'), [
            'email' => 'nobody@test.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    public function test_activity_log_page_is_admin_only(): void
    {
        $student = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($student)
            ->get(route('admin.activity'))
            ->assertStatus(403);

        $this->actingAs($admin)
            ->get(route('admin.activity'))
            ->assertOk()
            ->assertSee('Admin Activity Log');
    }
}
