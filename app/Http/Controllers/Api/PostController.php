<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

class PostController extends Controller
{
    use AuthorizesRequests;
    /**
     * Display a listing of teacher's posts.
     */
    public function index(): JsonResponse
    {
        $teacher = auth()->user();
        
        $posts = $teacher->posts()
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $posts,
        ]);
    }

    /**
     * Store a newly created post.
     */
    public function store(StorePostRequest $request): JsonResponse
    {
        $teacher = auth()->user();

        $post = $teacher->posts()->create([
            'title' => $request->title,
            'description' => $request->description,
            'type' => $request->type ?? 'announcement',
            'attachment_url' => $request->attachment_url,
            'is_published' => $request->is_published ?? true,
            'published_at' => $request->is_published ? now() : null,
        ]);

        return response()->json([
            'success' => true,
            'data' => $post,
            'message' => 'Post created successfully',
        ], 201);
    }

    /**
     * Display the specified post.
     */
    public function show(Post $post): JsonResponse
    {
        $post->incrementViews();

        return response()->json([
            'success' => true,
            'data' => $post,
        ]);
    }

    /**
     * Update the specified post.
     */
    public function update(UpdatePostRequest $request, Post $post): JsonResponse
    {
        $this->authorize('update', $post);

        $post->update($request->validated());

        return response()->json([
            'success' => true,
            'data' => $post,
            'message' => 'Post updated successfully',
        ]);
    }

    /**
     * Delete the specified post.
     */
    public function destroy(Post $post): JsonResponse
    {
        $this->authorize('delete', $post);

        $post->delete();

        return response()->json([
            'success' => true,
            'message' => 'Post deleted successfully',
        ]);
    }

    /**
     * Publish the specified post.
     */
    public function publish(Post $post): JsonResponse
    {
        $this->authorize('update', $post);

        $post->publish();

        return response()->json([
            'success' => true,
            'data' => $post,
            'message' => 'Post published successfully',
        ]);
    }

    /**
     * Unpublish the specified post.
     */
    public function unpublish(Post $post): JsonResponse
    {
        $this->authorize('update', $post);

        $post->unpublish();

        return response()->json([
            'success' => true,
            'data' => $post,
            'message' => 'Post unpublished successfully',
        ]);
    }

    /**
     * Get posts by type.
     */
    public function getByType(string $type): JsonResponse
    {
        $teacher = auth()->user();

        if (!in_array($type, ['announcement', 'material', 'discussion'])) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid post type',
            ], 400);
        }

        $posts = $teacher->posts()
            ->ofType($type)
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $posts,
        ]);
    }
}
