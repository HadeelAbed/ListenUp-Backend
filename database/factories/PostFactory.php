<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Post>
 */
class PostFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\App\Models\Post>
     */
    protected $model = Post::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teacher_id' => Teacher::factory(),
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->paragraphs(2, true),
            'type' => 'announcement',
            'attachment_url' => $this->faker->optional(0.3)->url(),
            'views_count' => 0,
            'is_published' => true,
            'published_at' => $this->faker->optional(0.8)->dateTimeThisMonth(),
        ];
    }

    /**
     * State: unpublished post
     */
    public function unpublished(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'is_published' => false,
                'published_at' => null,
            ];
        });
    }

    /**
     * State: announcement type
     */
    public function announcement(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'announcement',
            ];
        });
    }

    /**
     * State: material type
     */
    public function material(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'material',
            ];
        });
    }

    /**
     * State: discussion type
     */
    public function discussion(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'discussion',
            ];
        });
    }

    /**
     * State: with attachment
     */
    public function withAttachment(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'attachment_url' => $this->faker->url(),
            ];
        });
    }
}
