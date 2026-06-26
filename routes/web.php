<?php

use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

Route::get('/', [UploadController::class, 'index'])->name('upload.form');
Route::post('/procesar', [UploadController::class, 'process'])->name('upload.process');
Route::get('/exportar-resumen', [UploadController::class, 'exportSummary'])->name('upload.export');
