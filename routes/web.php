<?php

use App\Http\Controllers\PdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

Route::middleware(['web', 'auth'])->prefix('pdf')->name('pdf.')->group(function (): void {
    Route::get('/agreement/{legalDocument}', [PdfController::class, 'agreement'])->name('agreement');
    Route::get('/receipt/{payment}', [PdfController::class, 'receipt'])->name('receipt');
    Route::get('/notice/{legalNotice}', [PdfController::class, 'notice'])->name('notice');
});
