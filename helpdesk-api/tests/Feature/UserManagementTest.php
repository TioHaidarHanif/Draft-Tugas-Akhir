<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private $admin;
    private $student;

    protected function setUp(): void
    {
        parent::setUp();

        // Create an admin user
        $this->admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@adminhelpdesk.ac.id'
        ]);

        // Create a student user
        $this->student = User::factory()->create([
            'role' => 'student',
            'email' => 'student@student.telkomuniversity.ac.id'
        ]);
    }

    /** @test */
    public function admin_can_view_all_users()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/users');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => ['id', 'name', 'email', 'role']
                ]
            ]);
    }

    /** @test */
    public function student_cannot_view_all_users()
    {
        Sanctum::actingAs($this->student);

        $response = $this->getJson('/api/users');

        $response->assertStatus(403);
    }

    /** @test */
    public function admin_can_view_user_details()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->getJson("/api/users/{$this->student->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => ['id', 'name', 'email', 'role']
            ]);
    }

    /** @test */
    public function admin_can_update_user()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->patchJson("/api/users/{$this->student->id}", [
            'name' => 'Updated Name',
            'email' => 'updated@student.telkomuniversity.ac.id'
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.email', 'updated@student.telkomuniversity.ac.id');
    }

    /** @test */
    public function admin_can_update_user_role()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->patchJson("/api/users/{$this->student->id}/role", [
            'role' => 'disposisi'
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.role', 'disposisi');
    }

    /** @test */
    public function admin_cannot_update_role_to_invalid_value()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->patchJson("/api/users/{$this->student->id}/role", [
            'role' => 'invalid_role'
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function admin_can_delete_user()
    {
        Sanctum::actingAs($this->admin);

        $user = User::factory()->create();

        $response = $this->deleteJson("/api/users/{$user->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    /** @test */
    public function admin_can_view_user_statistics()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/users/statistics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'total_users',
                    'role_distribution' => [
                        'admin',
                        'disposisi',
                        'student'
                    ]
                ]
            ]);
    }

    /** @test */
    public function email_must_be_valid_domain()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->patchJson("/api/users/{$this->student->id}", [
            'email' => 'test@invaliddomain.com'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }
}