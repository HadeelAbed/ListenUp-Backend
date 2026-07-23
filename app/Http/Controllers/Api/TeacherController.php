<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TeacherService;
use Illuminate\Http\JsonResponse;

class TeacherController extends Controller
{
    /**
     * Teacher Service instance
     * 
     * الـ Service يُضخ تلقائياً من Laravel Container
     * شكراً للـ Dependency Injection!
     */
    protected $teacherService;

    /**
     * Constructor - استقبل Service
     */
    public function __construct(TeacherService $teacherService)
    {
        $this->teacherService = $teacherService;
    }

    /**
     * Get all teachers
     * GET /api/teachers
     */
    public function index(): JsonResponse
    {
        try {
            $teachers = $this->teacherService->getAll();
            
            return response()->json([
                'success' => true,
                'data' => $teachers,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching teachers: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get teacher by ID
     * GET /api/teachers/{id}
     */
    public function show($id): JsonResponse
    {
        try {
            $teacher = $this->teacherService->getById($id);
            
            return response()->json([
                'success' => true,
                'data' => $teacher,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Teacher not found',
            ], 404);
        }
    }

    /**
     * Get teacher dashboard
     * GET /api/teachers/{id}/dashboard
     */
    public function dashboard($id): JsonResponse
    {
        try {
            $stats = $this->teacherService->getDashboardStats($id);
            
            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dashboard not found',
            ], 404);
        }
    }

    /**
     * Get teacher profile
     * GET /api/teachers/{id}/profile
     */
    public function profile($id): JsonResponse
    {
        try {
            $profile = $this->teacherService->getProfile($id);
            
            return response()->json([
                'success' => true,
                'data' => $profile,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Profile not found',
            ], 404);
        }
    }

    /**
     * Update teacher
     * PUT /api/teachers/{id}
     */
    public function update($id): JsonResponse
    {
        try {
            $data = request()->validate([
                'name' => 'sometimes|string|max:255',
                'email' => 'sometimes|email|unique:teachers,email,' . $id,
                'password' => 'sometimes|string|min:8',
            ]);

            $teacher = $this->teacherService->update($id, $data);
            
            return response()->json([
                'success' => true,
                'data' => $teacher,
                'message' => 'Teacher updated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating teacher: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete teacher
     * DELETE /api/teachers/{id}
     */
    public function destroy($id): JsonResponse
    {
        try {
            $this->teacherService->delete($id);
            
            return response()->json([
                'success' => true,
                'message' => 'Teacher deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting teacher: ' . $e->getMessage(),
            ], 500);
        }
    }
}
