<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EnrolmentController;
use App\Http\Controllers\Api\LiveClassController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

// All paths start with /api/v1 (see bootstrap/app.php).

Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

// Authenticated by signature, not by a user.
Route::post('webhooks/live/{provider}', WebhookController::class)
    ->withoutMiddleware('throttle:api')->middleware('throttle:webhooks')->name('api.webhooks.live');

Route::middleware(['auth:sanctum', 'active'])->name('api.')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);
    Route::get('dashboard', DashboardController::class);
    Route::get('my/progress', [EnrolmentController::class, 'mine']);

    Route::get('courses', [CourseController::class, 'index']);
    Route::post('courses', [CourseController::class, 'store']);
    Route::get('courses/{course}', [CourseController::class, 'show']);
    Route::put('courses/{course}', [CourseController::class, 'update']);
    Route::get('courses/{course}/students', [CourseController::class, 'students']);
    Route::post('courses/{course}/batches', [CourseController::class, 'storeBatch']);
    Route::put('batches/{batch}', [CourseController::class, 'updateBatch']);

    Route::post('courses/{course}/modules', [ContentController::class, 'storeModule']);
    Route::post('modules/{module}/lessons', [ContentController::class, 'storeLesson'])->name('modules.lessons.store');
    Route::get('lessons/{lesson}', [ContentController::class, 'showLesson'])->name('lessons.show');
    Route::put('lessons/{lesson}', [ContentController::class, 'updateLesson'])->name('lessons.update');
    Route::get('lessons/{lesson}/download', [ContentController::class, 'download'])->name('lessons.download');
    Route::put('lessons/{lesson}/completion', [ContentController::class, 'complete']);
    Route::delete('lessons/{lesson}/completion', [ContentController::class, 'undo']);

    Route::get('enrolments', [EnrolmentController::class, 'index']);
    Route::post('enrolments', [EnrolmentController::class, 'store']);
    Route::get('enrolments/{enrolment}', [EnrolmentController::class, 'show']);
    Route::post('enrolments/{enrolment}/transfer', [EnrolmentController::class, 'transfer']);
    Route::post('enrolments/{enrolment}/status', [EnrolmentController::class, 'status']);

    Route::get('live-classes', [LiveClassController::class, 'index']);
    Route::post('courses/{course}/live-classes', [LiveClassController::class, 'store']);
    Route::get('live-classes/{liveClass}', [LiveClassController::class, 'show']);
    Route::put('live-classes/{liveClass}', [LiveClassController::class, 'update']);
    Route::post('live-classes/{liveClass}/start', [LiveClassController::class, 'start']);
    Route::post('live-classes/{liveClass}/complete', [LiveClassController::class, 'complete']);
    Route::post('live-classes/{liveClass}/cancel', [LiveClassController::class, 'cancel']);
    Route::post('live-classes/{liveClass}/join', [LiveClassController::class, 'join']);
    Route::put('live-classes/{liveClass}/recording', [LiveClassController::class, 'recording']);
    Route::get('live-classes/{liveClass}/attendance', [LiveClassController::class, 'attendance']);
    Route::put('attendances/{attendance}/override', [LiveClassController::class, 'override']);

    Route::middleware('can:admin')->group(function () {
        Route::get('users', [UserController::class, 'index']);
        Route::post('users', [UserController::class, 'store']);
        Route::put('users/{user}', [UserController::class, 'update']);
    });
});
