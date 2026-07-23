<?php

namespace Tests\Unit;

use App\Models\Post;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostUnitTest extends TestCase
{
    use RefreshDatabase;

    private Teacher $teacher;
    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = Teacher::factory()->create();
        $this->post = Post::factory()->create(['teacher_id' => $this->teacher->id]);
    }

    /**
     * Test post belongs to teacher
     */
    public function test_post_belongs_to_teacher(): void
    {
        $this->assertInstanceOf(Teacher::class, $this->post->teacher);
        $this->assertEquals($this->teacher->id, $this->post->teacher->id);
    }

    /**
     * Test teacher has posts relationship
     */
    public function test_teacher_has_many_posts(): void
    {
        Post::factory(3)->create(['teacher_id' => $this->teacher->id]);

        $this->assertCount(4, $this->teacher->posts);
    }

    /**
     * Test post can be published
     */
    public function test_post_can_be_published(): void
    {
        $post = Post::factory()->create([
            'teacher_id' => $this->teacher->id,
            'is_published' => false,
            'published_at' => null,
        ]);

        $post->publish();

        $this->assertTrue($post->is_published);
        $this->assertNotNull($post->published_at);
    }

    /**
     * Test post can be unpublished
     */
    public function test_post_can_be_unpublished(): void
    {
        $post = Post::factory()->create([
            'teacher_id' => $this->teacher->id,
            'is_published' => true,
        ]);

        $post->unpublish();

        $this->assertFalse($post->is_published);
    }

    /**
     * Test post views can be incremented
     */
    public function test_post_views_can_be_incremented(): void
    {
        $this->assertEquals(0, $this->post->views_count);

        $this->post->incrementViews();

        $this->assertEquals(1, $this->post->fresh()->views_count);

        $this->post->incrementViews();
        $this->post->incrementViews();

        $this->assertEquals(3, $this->post->fresh()->views_count);
    }

    /**
     * Test published scope
     */
    public function test_published_scope(): void
    {
        Post::factory(2)->create(['teacher_id' => $this->teacher->id, 'is_published' => true]);
        Post::factory(1)->create(['teacher_id' => $this->teacher->id, 'is_published' => false]);

        $publishedPosts = Post::published()->get();

        $this->assertTrue($publishedPosts->every(fn ($post) => $post->is_published));
    }

    /**
     * Test ofType scope
     */
    public function test_of_type_scope(): void
    {
        Post::factory(2)->create(['teacher_id' => $this->teacher->id, 'type' => 'material']);
        Post::factory(1)->create(['teacher_id' => $this->teacher->id, 'type' => 'discussion']);

        $materialPosts = Post::ofType('material')->get();

        $this->assertCount(2, $materialPosts);
        $this->assertTrue($materialPosts->every(fn ($post) => $post->type === 'material'));
    }

    /**
     * Test byTeacher scope
     */
    public function test_by_teacher_scope(): void
    {
        $otherTeacher = Teacher::factory()->create();
        
        Post::factory(3)->create(['teacher_id' => $this->teacher->id]);
        Post::factory(2)->create(['teacher_id' => $otherTeacher->id]);

        $teacherPosts = Post::byTeacher($this->teacher->id)->get();

        $this->assertTrue($teacherPosts->every(fn ($post) => $post->teacher_id === $this->teacher->id));
    }

    /**
     * Test post fillable attributes
     */
    public function test_post_fillable_attributes(): void
    {
        $now = \Carbon\Carbon::now()->startOfSecond();
        $data = [
            'teacher_id' => $this->teacher->id,
            'title' => 'Test Title',
            'description' => 'Test Description',
            'type' => 'announcement',
            'attachment_url' => 'https://example.com/file.pdf',
            'is_published' => true,
            'published_at' => $now,
        ];

        $post = Post::create($data);

        foreach ($data as $key => $value) {
            if ($value instanceof \DateTime) {
                $this->assertEquals(
                    $value->format('Y-m-d H:i:s'),
                    $post->$key->format('Y-m-d H:i:s')
                );
            } else {
                $this->assertEquals($value, $post->$key);
            }
        }
    }

    /**
     * Test post has correct casts
     */
    public function test_post_has_correct_casts(): void
    {
        $post = Post::factory()->create(['published_at' => now()]);

        $this->assertInstanceOf(\DateTime::class, $post->published_at);
        $this->assertInstanceOf(\DateTime::class, $post->created_at);
        $this->assertInstanceOf(\DateTime::class, $post->updated_at);
    }

    /**
     * Test post cascade delete with teacher
     */
    public function test_post_cascade_delete_with_teacher(): void
    {
        $postId = $this->post->id;

        $this->teacher->delete();

        $this->assertDatabaseMissing('posts', ['id' => $postId]);
    }

    /**
     * Test post default values
     */
    public function test_post_default_values(): void
    {
        $post = Post::factory()->create(['views_count' => 0]);

        $this->assertEquals(0, $post->views_count);
        $this->assertTrue($post->is_published);
        $this->assertEquals('announcement', $post->type);
    }
}
