<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentLockController;
use App\Http\Controllers\DocumentVersionController;
use App\Http\Controllers\DocumentCommentController;
use App\Http\Controllers\DocumentCompareController;
use App\Http\Controllers\DocumentShareController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [LoginController::class, 'create']);
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::get('/shared/{token}', [DocumentShareController::class, 'show'])->name('shares.show');
Route::get('/shared/{token}/download', [DocumentShareController::class, 'download'])->name('shares.download');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/api-tokens', [ApiTokenController::class, 'index'])->name('api-tokens.index');
    Route::post('/api-tokens', [ApiTokenController::class, 'store'])->name('api-tokens.store');
    Route::delete('/api-tokens/{token}', [ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('/trash', [TrashController::class, 'index'])->middleware('document-manager')->name('trash.index');
    Route::get('/documents/live-search', [DocumentController::class, 'liveSearch'])->middleware('folder-access:read')->name('documents.live-search');
    Route::post('/trash/documents/{document}', [TrashController::class, 'destroyDocument'])->middleware('document-manager')->name('trash.documents.destroy');
    Route::post('/trash/folders/{folder}', [TrashController::class, 'destroyFolder'])->middleware('document-manager')->name('trash.folders.destroy');
    Route::post('/trash/documents/{document}/restore', [TrashController::class, 'restoreDocument'])
        ->middleware('document-manager')->withTrashed()->name('trash.documents.restore');
    Route::post('/trash/folders/{folder}/restore', [TrashController::class, 'restoreFolder'])
        ->middleware('document-manager')->withTrashed()->name('trash.folders.restore');
    Route::get('/documents', [DocumentController::class, 'index'])->middleware('folder-access:read')->name('documents.index');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->middleware('folder-access:read')->name('documents.download');
    Route::get('/documents/{document}/preview', [DocumentController::class, 'preview'])->middleware('folder-access:read')->name('documents.preview');
    Route::get('/documents/{document}/preview/file', [DocumentController::class, 'previewFile'])->middleware('folder-access:read')->name('documents.preview.file');
    Route::get('/documents/{document}/versions', [DocumentVersionController::class, 'index'])->middleware('folder-access:read')->name('documents.versions.index');
    Route::get('/documents/{document}/versions/{version}/download', [DocumentVersionController::class, 'download'])->middleware('folder-access:read')->name('documents.versions.download');
    Route::get('/documents/{document}/versions/{version}/preview', [DocumentVersionController::class, 'preview'])->middleware('folder-access:read')->name('documents.versions.preview');
    Route::get('/documents/{document}/versions/{version}/preview/file', [DocumentVersionController::class, 'previewFile'])->middleware('folder-access:read')->name('documents.versions.preview.file');
    Route::post('/documents/{document}/versions/{version}/review', [DocumentVersionController::class, 'review'])
        ->middleware('folder-access:review')->name('documents.versions.review');
    Route::get('/documents/{document}/compare', [DocumentCompareController::class, 'show'])
        ->middleware('folder-access:read')->name('documents.compare');
    Route::post('/documents/{document}/versions/{version}/comments', [DocumentCommentController::class, 'store'])
        ->middleware('folder-access:review')->name('documents.versions.comments.store');

    Route::middleware('document-manager')->group(function () {
        Route::post('/folders', [FolderController::class, 'store'])->middleware('folder-access:edit')->name('folders.store');
        Route::patch('/folders/{folder}/rename', [FolderController::class, 'rename'])->middleware('folder-access:edit')->name('folders.rename');
        Route::patch('/folders/{folder}/move', [FolderController::class, 'move'])->middleware('folder-access:edit')->name('folders.move');
        Route::post('/folders/{folder}/permissions', [FolderController::class, 'updatePermissions'])->middleware('admin')->name('folders.permissions');
        Route::post('/documents', [DocumentController::class, 'store'])->middleware('folder-access:edit')->name('documents.store');
        Route::patch('/documents/{document}/rename', [DocumentController::class, 'rename'])->middleware('folder-access:edit')->name('documents.rename');
        Route::patch('/documents/{document}/move', [DocumentController::class, 'move'])->middleware('folder-access:edit')->name('documents.move');
        Route::post('/documents/{document}/versions', [DocumentVersionController::class, 'store'])->middleware('folder-access:edit')->name('documents.versions.store');
        Route::post('/documents/{document}/versions/{version}/restore', [DocumentVersionController::class, 'restore'])->middleware('folder-access:edit')->name('documents.versions.restore');
        Route::post('/documents/{document}/lock', [DocumentLockController::class, 'lock'])->middleware('folder-access:edit')->name('documents.lock');
        Route::post('/documents/{document}/unlock', [DocumentLockController::class, 'unlock'])->middleware('folder-access:edit')->name('documents.unlock');
        Route::post('/documents/{document}/tags', [TagController::class, 'document'])->middleware('folder-access:edit')->name('documents.tags');
        Route::post('/folders/{folder}/tags', [TagController::class, 'folder'])->middleware('folder-access:edit')->name('folders.tags');
        Route::post('/documents/{document}/shares', [DocumentShareController::class, 'store'])->middleware('folder-access:read')->name('documents.shares.store');
        Route::post('/documents/{document}/shares/{share}/revoke', [DocumentShareController::class, 'revoke'])->name('documents.shares.revoke');
    });

    Route::middleware('admin')->group(function () {
        Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('/backups/create', [BackupController::class, 'create'])->name('backups.create');
        Route::post('/backups/restore', [BackupController::class, 'restore'])->name('backups.restore');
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
