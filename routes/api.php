<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DocumentApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('v1')->middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/documents', [DocumentApiController::class, 'index']);
    Route::get('/documents/{document}', [DocumentApiController::class, 'show']);
    Route::get('/documents/{document}/download', [DocumentApiController::class, 'download'])->name('v1.documents.download');
});
