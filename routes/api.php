<?php

use App\Http\Controllers\Api\MockPaymentController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\TeacherAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/teacher/register', [TeacherAuthController::class, 'register']);
Route::post('/teacher/login', [TeacherAuthController::class, 'login']);
Route::post('/mock-payment/charge', [MockPaymentController::class, 'charge']);

Route::middleware(['auth:sanctum', 'role:teacher'])->group(function () {
    Route::post('/teacher/subscribe', [SubscriptionController::class, 'store']);
});