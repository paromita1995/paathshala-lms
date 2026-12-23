<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\ContentController;
use App\Http\Controllers\Web\CourseController;
use App\Http\Controllers\Web\EnrolmentController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\LiveClassController;
use App\Http\Controllers\Web\MockRoomController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store'])->middleware('throttle:login');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/', [HomeController::class, 'dashboard'])->name('dashboard');
    Route::get('my-progress', [HomeController::class, 'progress'])->name('progress');

    Route::resource('courses', CourseController::class)->except('destroy');
    Route::get('courses/{course}/batches/create', [CourseController::class, 'createBatch'])->name('batches.create');
    Route::post('courses/{course}/batches', [CourseController::class, 'storeBatch'])->name('batches.store');
    Route::get('batches/{batch}/edit', [CourseController::class, 'editBatch'])->name('batches.edit');
    Route::put('batches/{batch}', [CourseController::class, 'updateBatch'])->name('batches.update');

    Route::post('courses/{course}/modules', [ContentController::class, 'storeModule'])->name('modules.store');
    Route::get('modules/{module}/lessons/create', [ContentController::class, 'createLesson'])->name('lessons.create');
    Route::post('modules/{module}/lessons', [ContentController::class, 'storeLesson'])->name('lessons.store');
    Route::get('lessons/{lesson}', [ContentController::class, 'showLesson'])->name('lessons.show');
    Route::get('lessons/{lesson}/edit', [ContentController::class, 'editLesson'])->name('lessons.edit');
    Route::put('lessons/{lesson}', [ContentController::class, 'updateLesson'])->name('lessons.update');
    Route::patch('lessons/{lesson}/publish', [ContentController::class, 'togglePublish'])->name('lessons.publish');
    Route::get('lessons/{lesson}/download', [ContentController::class, 'download'])->name('lessons.download');
    Route::put('lessons/{lesson}/completion', [ContentController::class, 'complete'])->name('lessons.complete');
    Route::delete('lessons/{lesson}/completion', [ContentController::class, 'undo']);

    Route::resource('enrolments', EnrolmentController::class)->only('index', 'create', 'store', 'show');
    Route::post('enrolments/{enrolment}/transfer', [EnrolmentController::class, 'transfer'])->name('enrolments.transfer');
    Route::post('enrolments/{enrolment}/status', [EnrolmentController::class, 'status'])->name('enrolments.status');

    Route::get('live-classes', [LiveClassController::class, 'index'])->name('live.index');
    Route::get('courses/{course}/live-classes/create', [LiveClassController::class, 'create'])->name('live.create');
    Route::post('courses/{course}/live-classes', [LiveClassController::class, 'store'])->name('live.store');
    Route::prefix('live-classes/{liveClass}')->name('live.')->group(function () {
        Route::get('/', [LiveClassController::class, 'show'])->name('show');
        Route::get('edit', [LiveClassController::class, 'edit'])->name('edit');
        Route::put('/', [LiveClassController::class, 'update'])->name('update');
        Route::post('start', [LiveClassController::class, 'start'])->name('start');
        Route::post('complete', [LiveClassController::class, 'complete'])->name('complete');
        Route::post('cancel', [LiveClassController::class, 'cancel'])->name('cancel');
        Route::post('join', [LiveClassController::class, 'join'])->name('join');
        Route::put('recording', [LiveClassController::class, 'recording'])->name('recording');
        Route::get('attendance', [LiveClassController::class, 'attendance'])->name('attendance');
    });
    Route::put('attendances/{attendance}/override', [LiveClassController::class, 'override'])->name('attendance.override');

    Route::resource('users', UserController::class)->only('index', 'create', 'store', 'edit', 'update')->middleware('can:admin');
});

if (config('lms.live.providers.mock')) {
    Route::get('mock-room', [MockRoomController::class, 'show'])->name('mock-room.show');
    Route::post('mock-room/event', [MockRoomController::class, 'event'])->middleware('throttle:60,1')->name('mock-room.event');
}
