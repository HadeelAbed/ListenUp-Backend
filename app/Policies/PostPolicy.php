<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\Teacher;

class PostPolicy
{
    /**
     * Determine whether the teacher can view a post.
     */
    public function view(?Teacher $teacher, Post $post): bool
    {
        return true; // Public viewing
    }

    /**
     * Determine whether the teacher can create posts.
     */
    public function create(Teacher $teacher): bool
    {
        return $teacher->isTeacher();
    }

    /**
     * Determine whether the teacher can update the post.
     */
    public function update(Teacher $teacher, Post $post): bool
    {
        return $teacher->id === $post->teacher_id;
    }

    /**
     * Determine whether the teacher can delete the post.
     */
    public function delete(Teacher $teacher, Post $post): bool
    {
        return $teacher->id === $post->teacher_id;
    }

    /**
     * Determine whether the teacher can publish the post.
     */
    public function publish(Teacher $teacher, Post $post): bool
    {
        return $teacher->id === $post->teacher_id;
    }

    /**
     * Determine whether the teacher can unpublish the post.
     */
    public function unpublish(Teacher $teacher, Post $post): bool
    {
        return $teacher->id === $post->teacher_id;
    }
}
