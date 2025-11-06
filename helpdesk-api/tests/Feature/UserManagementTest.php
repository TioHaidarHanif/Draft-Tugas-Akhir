<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        // Create an admin user
        $this->admin = User::factory()->create([
            'email' => 'admin@adminhelpdesk.ac.id',
            'role' => 'admin'
        ]);

        // Create a student user
        $this->student = User::factory()->create([
            'email' => 'student@student.telkomuniversity.ac.id',
            'role' => 'student'
        ]);
    }

    public function test_admin_can_view_all_users()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/users');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'users',
                    'pagination' => [
                        'total',
                        'per_page',
                        'current_page',
                        'last_page'
                    ]
                ]
            ]);
    }

    public function test_non_admin_cannot_view_all_users()
    {
        $response = $this->actingAs($this->student)
            ->getJson('/api/users');

        $response->assertStatus(403);
    }

    public function test_admin_can_view_single_user()
    {
        $response = $this->actingAs($this->admin)
            ->getJson("/api/users/{$this->student->id}");

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'id' => $this->student->id,
                    'email' => $this->student->email
                ]
            ]);
    }

    public function test_admin_can_update_user()
    {
        $response = $this->actingAs($this->admin)
            ->patchJson("/api/users/{$this->student->id}", [
                'name' => 'Updated Name',
                'email' => 'updated@student.telkomuniversity.ac.id'
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'name' => 'Updated Name',
                    'email' => 'updated@student.telkomuniversity.ac.id'
                ]
            ]);
    }

    public function test_admin_can_update_user_role()
    {
        $response = $this->actingAs($this->admin)
            ->patchJson("/api/users/{$this->student->id}/role", [
                'role' => 'disposisi'
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'id' => $this->student->id,
                    'role' => 'disposisi'
                ]
            ]);
    }

    public function test_admin_cannot_update_user_with_invalid_email()
    {
        $response = $this->actingAs($this->admin)
            ->patchJson("/api/users/{$this->student->id}", [
                'email' => 'invalid@gmail.com'
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_admin_can_delete_user()
    {
        $userToDelete = User::factory()->create([
            'role' => 'student'
        ]);

        $response = $this->actingAs($this->admin)
            ->deleteJson("/api/users/{$userToDelete->id}");

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'User deleted successfully'
            ]);

        $this->assertDatabaseMissing('users', [
            'id' => $userToDelete->id
        ]);
    }

    public function test_admin_can_view_user_statistics()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/users/statistics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'total',
                    'by_role' => [
                        'admin',
                        'disposisi',
                        'student'
                    ],
                    'registered_today',
                    'registered_this_month'
                ]
            ]);
    }
}