<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Create users with different roles
        $this->adminUser = User::factory()->admin()->create();
        $this->regularUser = User::factory()->student()->create();
    }

    public function test_anyone_can_list_categories(): void
    {
        $category = Category::factory()->create();
        $subCategory = $category->subCategories()->create(['name' => 'Test Sub Category']);

        $response = $this->getJson('/api/categories');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'created_at',
                        'updated_at',
                        'sub_categories'
                    ]
                ]
            ]);
    }

    public function test_admin_can_create_category(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/categories', [
                'name' => 'Test Category'
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'name',
                    'created_at',
                    'updated_at'
                ]
            ]);

        $this->assertDatabaseHas('categories', [
            'name' => 'Test Category'
        ]);
    }

    public function test_admin_cannot_create_duplicate_category(): void
    {
        Category::create(['name' => 'Test Category']);

        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/categories', [
                'name' => 'Test Category'
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_regular_user_cannot_create_category(): void
    {
        $response = $this->actingAs($this->regularUser)
            ->postJson('/api/categories', [
                'name' => 'Test Category'
            ]);

        $response->assertStatus(403);
    }

    public function test_admin_can_create_subcategory(): void
    {
        $category = Category::create(['name' => 'Test Category']);

        $response = $this->actingAs($this->adminUser)
            ->postJson("/api/categories/{$category->id}/sub-categories", [
                'name' => 'Test Sub Category'
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'category_id',
                    'name',
                    'created_at',
                    'updated_at'
                ]
            ]);

        $this->assertDatabaseHas('sub_categories', [
            'category_id' => $category->id,
            'name' => 'Test Sub Category'
        ]);
    }

    public function test_admin_cannot_create_duplicate_subcategory_in_same_category(): void
    {
        $category = Category::create(['name' => 'Test Category']);
        $category->subCategories()->create(['name' => 'Test Sub Category']);

        $response = $this->actingAs($this->adminUser)
            ->postJson("/api/categories/{$category->id}/sub-categories", [
                'name' => 'Test Sub Category'
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_regular_user_cannot_create_subcategory(): void
    {
        $category = Category::create(['name' => 'Test Category']);

        $response = $this->actingAs($this->regularUser)
            ->postJson("/api/categories/{$category->id}/sub-categories", [
                'name' => 'Test Sub Category'
            ]);

        $response->assertStatus(403);
    }
}