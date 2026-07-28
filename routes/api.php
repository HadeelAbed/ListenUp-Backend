<?php

use App\Http\Controllers\Api\ExamResultsController;
use App\Http\Controllers\Api\MockPaymentController;
use App\Http\Controllers\Api\PaymentMethodController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\StudentAuthController;
use App\Http\Controllers\Api\StudentExamController;
use App\Http\Controllers\Api\StudentPostController;
use App\Http\Controllers\Api\StudentResultsController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\TeacherAuthController;
use App\Http\Controllers\Api\TeacherController;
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
        Route::get('/', [TeacherController::class, 'index']);

        Route::post('/subscribe', [SubscriptionController::class, 'store']);
        Route::get('/subscription/current', [SubscriptionController::class, 'current']);
        Route::post('/subscription/cancel', [SubscriptionController::class, 'cancel']);
        Route::get('/subscription/history', [SubscriptionController::class, 'history']);
        Route::get('/payments', [SubscriptionController::class, 'payments']);

        Route::get('/payment-methods', [PaymentMethodController::class, 'index']);
        Route::post('/payment-methods', [PaymentMethodController::class, 'store']);
        Route::get('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'show']);
        Route::delete('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy']);
        Route::post('/payment-methods/{paymentMethod}/set-default', [PaymentMethodController::class, 'setDefault']);

        Route::get('/students', [TeacherStudentController::class, 'index']);
        Route::post('/students', [TeacherStudentController::class, 'store']);

        Route::get('/exams', [TeacherExamController::class, 'index']);
        Route::post('/exams', [TeacherExamController::class, 'store']);
        Route::get('/exams/{exam}', [TeacherExamController::class, 'show']);
        Route::put('/exams/{exam}', [TeacherExamController::class, 'update']);
        Route::delete('/exams/{exam}', [TeacherExamController::class, 'destroy']);
        Route::get('/exams/{exam}/generate-code', [TeacherExamController::class, 'generateCode']);
        Route::post('/exams/{exam}/save-and-generate-code', [TeacherExamController::class, 'saveAndGenerateCode']);
        Route::post('/exams/{exam}/activate', [TeacherExamController::class, 'activate']);
        Route::post('/exams/{exam}/close', [TeacherExamController::class, 'close']);

        Route::get('/exams/{exam}/questions', [QuestionController::class, 'index']);
        Route::post('/exams/{exam}/questions', [QuestionController::class, 'store']);
        Route::get('/exams/{exam}/questions/{question}', [QuestionController::class, 'show']);
        Route::put('/exams/{exam}/questions/{question}', [QuestionController::class, 'update']);
        Route::delete('/exams/{exam}/questions/{question}', [QuestionController::class, 'destroy']);

        Route::get('/exams/{exam}/results', [ExamResultsController::class, 'index']);

        Route::get('/posts', [PostController::class, 'index']);
        Route::post('/posts', [PostController::class, 'store']);
        Route::get('/posts/type/{type}', [PostController::class, 'getByType']);
        Route::get('/posts/{post}', [PostController::class, 'show']);
        Route::put('/posts/{post}', [PostController::class, 'update']);
        Route::delete('/posts/{post}', [PostController::class, 'destroy']);
        Route::post('/posts/{post}/publish', [PostController::class, 'publish']);
        Route::post('/posts/{post}/unpublish', [PostController::class, 'unpublish']);

        Route::get('/{id}', [TeacherController::class, 'show']);
        Route::get('/{id}/dashboard', [TeacherController::class, 'dashboard']);
        Route::get('/{id}/profile', [TeacherController::class, 'profile']);
        Route::put('/{id}', [TeacherController::class, 'update']);
        Route::delete('/{id}', [TeacherController::class, 'destroy']);
    });
});

Route::prefix('student')->group(function () {
    Route::post('/register', [StudentAuthController::class, 'register']);
    Route::post('/login', [StudentAuthController::class, 'login']);
    Route::post('/login/exam-code', [StudentAuthController::class, 'loginWithExamCode']);

    Route::middleware(['auth:sanctum', 'role:student'])->group(function () {
        Route::get('/posts', [StudentPostController::class, 'index']);
        Route::get('/posts/{post}', [StudentPostController::class, 'show']);

        Route::get('/exams', [StudentExamController::class, 'index']);
        Route::get('/exams/{exam}', [StudentExamController::class, 'show']);
        Route::post('/exams/{exam}/submit', [StudentExamController::class, 'submit']);

        Route::get('/results', [StudentResultsController::class, 'index']);
        Route::get('/results/{attempt}', [StudentResultsController::class, 'show']);
    });
});

Route::post('/mock-payment/charge', [MockPaymentController::class, 'charge']);
