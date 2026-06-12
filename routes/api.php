<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TranslationController;
use Illuminate\Support\Facades\Route;

Route::post('/tokens', [AuthController::class, 'issueToken']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/translations/export/{locale}', [TranslationController::class, 'export']);
    Route::get('/translations', [TranslationController::class, 'index']);
    Route::post('/translations', [TranslationController::class, 'store']);
    Route::get('/translations/{translation}', [TranslationController::class, 'show']);
    Route::patch('/translations/{translation}', [TranslationController::class, 'update']);
});
