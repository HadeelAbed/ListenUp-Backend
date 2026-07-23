<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostFeatureTest extends TestCase
{
    use RefreshDatabase;

    private Teacher $teacher;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a teacher and get auth token
        $this->teacher = Teacher::factory()->create([
            'email' => 'teacher@test.com',
            'password' => bcrypt('password'),
        ]);

        // Create token for authentication
        $this->token = $this->teacher->createToken('test-token')->plainTextToken;
    }

    /**
     * Test teacher can create a post
     */
    public function test_teacher_can_create_post(): void
    {
        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->postJson('/api/teacher/posts', [
            'title' => 'Welcome to Class',
            'description' => 'This is the first announcement for our class.',
            'type' => 'announcement',
            'is_published' => true,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Post created successfully',
            ])
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'description',
                    'type',
                    'teacher_id',
                    'is_published',
                    'published_at',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertDatabaseHas('posts', [
            'teacher_id' => $this->teacher->id,
            'title' => 'Welcome to Class',
            'type' => 'announcement',
        ]);
    }

    /**
     * Test teacher can get all their posts
     */
    public function test_teacher_can_get_all_posts(): void
    {
        Post::factory(3)->create(['teacher_id' => $this->teacher->id]);
        Post::factory(2)->create(); // Posts from other teachers

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->getJson('/api/teacher/posts');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(3, 'data.data');
    }

    /**
     * Test teacher can view a specific post
     */
    public function test_teacher_can_view_post(): void
    {
        $post = Post::factory()->create(['teacher_id' => $this->teacher->id]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->getJson("/api/teacher/posts/$post->id");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $post->id,
                    'title' => $post->title,
                    'teacher_id' => $this->teacher->id,
                ],
            ]);

        // Check that views count increased
        $this->assertEquals(1, $post->fresh()->views_count);
    }

    /**
     * Test teacher can update their own post
     */
    public function test_teacher_can_update_own_post(): void
    {
        $post = Post::factory()->create(['teacher_id' => $this->teacher->id]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->putJson("/api/teacher/posts/$post->id", [
            'title' => 'Updated Title',
            'description' => 'Updated description content.',
            'type' => 'material',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'title' => 'Updated Title',
                    'description' => 'Updated description content.',
                    'type' => 'material',
                ],
            ]);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Updated Title',
            'type' => 'material',
        ]);
    }

    /**
     * Test teacher cannot update another teacher's post
     */
    public function test_teacher_cannot_update_other_teacher_post(): void
    {
        $otherTeacher = Teacher::factory()->create();
        $post = Post::factory()->create(['teacher_id' => $otherTeacher->id]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->putJson("/api/teacher/posts/$post->id", [
            'title' => 'Hacked Title',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test teacher can delete their own post
     */
    public function test_teacher_can_delete_own_post(): void
    {
        $post = Post::factory()->create(['teacher_id' => $this->teacher->id]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->deleteJson("/api/teacher/posts/$post->id");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Post deleted successfully',
            ]);

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    /**
     * Test teacher cannot delete another teacher's post
     */
    public function test_teacher_cannot_delete_other_teacher_post(): void
    {
        $otherTeacher = Teacher::factory()->create();
        $post = Post::factory()->create(['teacher_id' => $otherTeacher->id]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->deleteJson("/api/teacher/posts/$post->id");

        $response->assertStatus(403);
    }

    /**
     * Test teacher can publish a post
     */
    public function test_teacher_can_publish_post(): void
    {
        $post = Post::factory()->create([
            'teacher_id' => $this->teacher->id,
            'is_published' => false,
        ]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->postJson("/api/teacher/posts/$post->id/publish");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_published' => true,
                ],
            ]);

        $this->assertTrue((bool) $post->fresh()->is_published);
        $this->assertNotNull($post->fresh()->published_at);
    }

    /**
     * Test teacher can unpublish a post
     */
    public function test_teacher_can_unpublish_post(): void
    {
        $post = Post::factory()->create([
            'teacher_id' => $this->teacher->id,
            'is_published' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->postJson("/api/teacher/posts/$post->id/unpublish");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'is_published' => false,
                ],
            ]);

        $this->assertFalse((bool) $post->fresh()->is_published);
    }

    /**
     * Test teacher can filter posts by type
     */
    public function test_teacher_can_filter_posts_by_type(): void
    {
        Post::factory(2)->create(['teacher_id' => $this->teacher->id, 'type' => 'announcement']);
        Post::factory(2)->create(['teacher_id' => $this->teacher->id, 'type' => 'material']);

        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->getJson('/api/teacher/posts/type/announcement');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data.data');
    }

    /**
     * Test validation error on create with missing fields
     */
    public function test_validation_error_on_create_with_missing_fields(): void
    {
        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->postJson('/api/teacher/posts', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'description']);
    }

    /**
     * Test validation error on create with invalid attachment URL
     */
    public function test_validation_error_on_invalid_attachment_url(): void
    {
        $response = $this->withHeaders([
            'Authorization' => "Bearer $this->token",
            'Accept' => 'application/json',
        ])->postJson('/api/teacher/posts', [
            'title' => 'Post Title',
            'description' => 'Post description',
            'attachment_url' => 'not-a-valid-url',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['attachment_url']);
    }

    /**
     * Test unauthenticated user cannot create post
     */
    public function test_unauthenticated_user_cannot_create_post(): void
    {
        $response = $this->postJson('/api/teacher/posts', [
            'title' => 'Post Title',
            'description' => 'Post description',
        ]);

        $response->assertStatus(401);
    }
}
