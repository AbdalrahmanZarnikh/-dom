<?php

use App\Http\Controllers\Api\ExportController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [ExportController::class, 'health']);
Route::post('/save', [ExportController::class, 'store']);
Route::get('/exports', [ExportController::class, 'index']);
Route::get('/exports/{id}/html', [ExportController::class, 'showHtml']);
Route::get('/exports/{id}/json', [ExportController::class, 'showJson']);
