<?php

use App\Http\Controllers\Api\MockPaymentController;
use App\Http\Controllers\Api\StudentAuthController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\TeacherAuthController;
use App\Http\Controllers\Api\TeacherExamController;
use App\Http\Controllers\Api\TeacherStudentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('teacher')->group(function () {
    Route::post('/register', [TeacherAuthController::class, 'register']);
    Route::post('/login', [TeacherAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'role:teacher'])->group(function () {
        Route::post('/subscribe', [SubscriptionController::class, 'store']);
        Route::get('/students', [TeacherStudentController::class, 'index']);
        Route::post('/students', [TeacherStudentController::class, 'store']);

        Route::get('/exams', [TeacherExamController::class, 'index']);
        Route::post('/exams', [TeacherExamController::class, 'store']);
        Route::get('/exams/{exam}', [TeacherExamController::class, 'show']);
        Route::put('/exams/{exam}', [TeacherExamController::class, 'update']);
        Route::delete('/exams/{exam}', [TeacherExamController::class, 'destroy']);
        Route::post('/exams/{exam}/generate-code', [TeacherExamController::class, 'generateCode']);
        Route::post('/exams/{exam}/save-and-generate-code', [TeacherExamController::class, 'saveAndGenerateCode']);
        Route::post('/exams/{exam}/activate', [TeacherExamController::class, 'activate']);
        Route::post('/exams/{exam}/close', [TeacherExamController::class, 'close']);
    });
});

Route::prefix('student')->group(function () {
    Route::post('/register', [StudentAuthController::class, 'register']);
    Route::post('/login', [StudentAuthController::class, 'login']);
    Route::post('/login/exam-code', [StudentAuthController::class, 'loginWithExamCode']);
});

Route::post('/mock-payment/charge', [MockPaymentController::class, 'charge']);
