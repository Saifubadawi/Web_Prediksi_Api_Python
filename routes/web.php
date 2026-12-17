<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\EksporController;
use App\Http\Controllers\EvaluasiModelController;
use App\Http\Controllers\HasilPrediksiController;
use App\Http\Controllers\InputJobController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard.index');
Route::post('/dataset/preview', [DatasetController::class, 'preview'])->name('dataset.preview');
Route::post('/dataset/proses', [DatasetController::class, 'store'])->name('dataset.store');
Route::get('/dataset/template', [DatasetController::class, 'template'])->name('dataset.template');
Route::get('/ekspor', [EksporController::class, 'index'])->name('ekspor.index');
Route::get('/input-job', [InputJobController::class, 'index'])->name('input-job.index');
Route::post('/input-job', [InputJobController::class, 'store'])->name('input-job.store');
Route::get('/hasil-prediksi/{prediction?}', [HasilPrediksiController::class, 'index'])->name('hasil-prediksi.index');
Route::delete('/prediksi/{prediction}', [HasilPrediksiController::class, 'destroy'])->name('prediksi.destroy');
Route::get('/evaluasi-model', [EvaluasiModelController::class, 'index'])->name('evaluasi-model.index');
