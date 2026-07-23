<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentPostController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $student = $request->user();

        if (! $student->created_by_teacher_id) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $posts = Post::where('teacher_id', $student->created_by_teacher_id)
            ->published()
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $posts,
        ]);
    }

    public function show(Post $post, Request $request): JsonResponse
    {
        $student = $request->user();

        if ($post->teacher_id !== $student->created_by_teacher_id) {
            return response()->json(['message' => 'هذا المنشور غير متاح لك.'], 404);
        }

        if (! $post->is_published) {
            return response()->json(['message' => 'هذا المنشور غير منشور حالياً.'], 404);
        }

        $post->incrementViews();

        return response()->json([
            'success' => true,
            'data' => $post,
        ]);
    }
}
