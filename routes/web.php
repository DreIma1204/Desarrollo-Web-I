<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentLockController;
use App\Http\Controllers\DocumentVersionController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [LoginController::class, 'create']);
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/trash', [TrashController::class, 'index'])->middleware('document-manager')->name('trash.index');
    Route::get('/documents/live-search', [DocumentController::class, 'liveSearch'])->name('documents.live-search');
    Route::post('/trash/documents/{document}', [TrashController::class, 'destroyDocument'])->middleware('document-manager')->name('trash.documents.destroy');
    Route::post('/trash/folders/{folder}', [TrashController::class, 'destroyFolder'])->middleware('document-manager')->name('trash.folders.destroy');
    Route::post('/trash/documents/{document}/restore', [TrashController::class, 'restoreDocument'])
        ->middleware('document-manager')->withTrashed()->name('trash.documents.restore');
    Route::post('/trash/folders/{folder}/restore', [TrashController::class, 'restoreFolder'])
        ->middleware('document-manager')->withTrashed()->name('trash.folders.restore');
    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::get('/documents/{document}/preview', [DocumentController::class, 'preview'])->name('documents.preview');
    Route::get('/documents/{document}/preview/file', [DocumentController::class, 'previewFile'])->name('documents.preview.file');
    Route::get('/documents/{document}/versions', [DocumentVersionController::class, 'index'])->name('documents.versions.index');
    Route::get('/documents/{document}/versions/{version}/download', [DocumentVersionController::class, 'download'])->name('documents.versions.download');
    Route::get('/documents/{document}/versions/{version}/preview', [DocumentVersionController::class, 'preview'])->name('documents.versions.preview');
    Route::get('/documents/{document}/versions/{version}/preview/file', [DocumentVersionController::class, 'previewFile'])->name('documents.versions.preview.file');
    Route::post('/documents/{document}/versions/{version}/review', [DocumentVersionController::class, 'review'])
        ->name('documents.versions.review');

    Route::middleware('document-manager')->group(function () {
        Route::post('/folders', [FolderController::class, 'store'])->name('folders.store');
        Route::patch('/folders/{folder}/rename', [FolderController::class, 'rename'])->name('folders.rename');
        Route::patch('/folders/{folder}/move', [FolderController::class, 'move'])->name('folders.move');
        Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::patch('/documents/{document}/rename', [DocumentController::class, 'rename'])->name('documents.rename');
        Route::patch('/documents/{document}/move', [DocumentController::class, 'move'])->name('documents.move');
        Route::post('/documents/{document}/versions', [DocumentVersionController::class, 'store'])->name('documents.versions.store');
        Route::post('/documents/{document}/versions/{version}/restore', [DocumentVersionController::class, 'restore'])->name('documents.versions.restore');
        Route::post('/documents/{document}/lock', [DocumentLockController::class, 'lock'])->name('documents.lock');
        Route::post('/documents/{document}/unlock', [DocumentLockController::class, 'unlock'])->name('documents.unlock');
    });

    Route::middleware('admin')->group(function () {
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::post('/trash/documents/{document}/force-delete', [TrashController::class, 'forceDeleteDocument'])
            ->withTrashed()->name('trash.documents.force-delete');
        Route::post('/trash/folders/{folder}/force-delete', [TrashController::class, 'forceDeleteFolder'])
            ->withTrashed()->name('trash.folders.force-delete');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
    });
});
