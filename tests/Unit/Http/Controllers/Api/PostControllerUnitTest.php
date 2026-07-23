<?php

namespace Tests\Unit\Http\Controllers\Api;

use App\Http\Controllers\Api\PostController;
use App\Models\Post;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostControllerUnitTest extends TestCase
{
    use RefreshDatabase;

    private Teacher $teacher;
    private string $token;
    private PostController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = Teacher::factory()->create();
        $this->token = $this->teacher->createToken('test-token')->plainTextToken;
        $this->controller = app(PostController::class);
    }

    /**
     * Test index method returns paginated posts
     */
    public function test_index_returns_paginated_posts(): void
    {
        Post::factory(20)->create(['teacher_id' => $this->teacher->id]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->getJson('/api/teacher/posts');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => [
                    'data' => [
                        [
                            'id',
                            'teacher_id',
                            'title',
                            'description',
                            'type',
                            'is_published',
                        ],
                    ],
                ],
            ]);
    }

    /**
     * Test store method creates post
     */
    public function test_store_creates_post(): void
    {
        $data = [
            'title' => 'Test Post',
            'description' => 'Test description for post',
            'type' => 'announcement',
            'is_published' => true,
        ];

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->postJson('/api/teacher/posts', $data);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Post created successfully',
                'data' => [
                    'title' => 'Test Post',
                    'description' => 'Test description for post',
                    'type' => 'announcement',
                    'teacher_id' => $this->teacher->id,
                ],
            ]);
    }

    /**
     * Test show method returns post with incremented views
     */
    public function test_show_increments_views(): void
    {
        $post = Post::factory()->create(['teacher_id' => $this->teacher->id, 'views_count' => 5]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->getJson("/api/teacher/posts/{$post->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $post->id,
                    'views_count' => 6,
                ],
            ]);
    }

    /**
     * Test update method updates post
     */
    public function test_update_updates_post(): void
    {
        $post = Post::factory()->create(['teacher_id' => $this->teacher->id]);

        $updates = [
            'title' => 'Updated Title',
            'description' => 'Updated description',
        ];

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->putJson("/api/teacher/posts/{$post->id}", $updates);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => $updates,
            ]);
    }

    /**
     * Test destroy method deletes post
     */
    public function test_destroy_deletes_post(): void
    {
        $post = Post::factory()->create(['teacher_id' => $this->teacher->id]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->deleteJson("/api/teacher/posts/{$post->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Post deleted successfully',
            ]);

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    /**
     * Test publish method publishes post
     */
    public function test_publish_publishes_post(): void
    {
        $post = Post::factory()->unpublished()->create(['teacher_id' => $this->teacher->id]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->postJson("/api/teacher/posts/{$post->id}/publish");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_published' => true,
                ],
            ]);
    }

    /**
     * Test unpublish method unpublishes post
     */
    public function test_unpublish_unpublishes_post(): void
    {
        $post = Post::factory()->create(['teacher_id' => $this->teacher->id, 'is_published' => true]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->postJson("/api/teacher/posts/{$post->id}/unpublish");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_published' => false,
                ],
            ]);
    }

    /**
     * Test getByType filters posts by type
     */
    public function test_get_by_type_filters_posts(): void
    {
        Post::factory(3)->announcement()->create(['teacher_id' => $this->teacher->id]);
        Post::factory(2)->material()->create(['teacher_id' => $this->teacher->id]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->getJson('/api/teacher/posts/type/announcement');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data.data');
    }

    /**
     * Test getByType rejects invalid type
     */
    public function test_get_by_type_rejects_invalid_type(): void
    {
        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->getJson('/api/teacher/posts/type/invalid');

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid post type',
            ]);
    }
}
