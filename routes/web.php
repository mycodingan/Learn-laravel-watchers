<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FileProcessController;

Route::get('/', function () {
    return redirect()->route('pipeline.index');
});

Route::prefix('pipeline')->name('pipeline.')->group(function () {
    Route::get('/', [FileProcessController::class, 'index'])->name('index');
    Route::get('/data/{id}', [FileProcessController::class, 'showData'])->name('show');
    Route::post('/move/{id}', [FileProcessController::class, 'moveToDb'])->name('move');
    Route::post('/export/{id}', [FileProcessController::class, 'exportBack'])->name('export');
    Route::post('/upload', [FileProcessController::class, 'upload'])->name('upload');
    Route::post('/retry/{id}', [FileProcessController::class, 'retry'])->name('retry');
    Route::delete('/delete/{id}', [FileProcessController::class, 'destroy'])->name('destroy');
});
