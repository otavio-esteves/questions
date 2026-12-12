<?php

use App\Http\Controllers\Editorial\QuestionController;
use App\Http\Middleware\EditorialLaboratory;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::view('/conta', 'account')
    ->middleware(['auth', 'verified', 'cache.headers:private;no_store'])
    ->name('account');

Route::middleware(['auth', 'verified', EditorialLaboratory::class])
    ->prefix('editorial')
    ->name('editorial.')
    ->group(function (): void {
        Route::get('/', [QuestionController::class, 'index'])->name('index');
        Route::get('/novo', [QuestionController::class, 'create'])->name('create');
        Route::post('/', [QuestionController::class, 'store'])->name('store');
        Route::get('/{revision}', [QuestionController::class, 'show'])->name('show');
        Route::get('/{revision}/editar', [QuestionController::class, 'edit'])->name('edit');
        Route::put('/{revision}', [QuestionController::class, 'update'])->name('update');
        Route::post('/{revision}/enviar', [QuestionController::class, 'submit'])->name('submit');
        Route::post('/{revision}/parecer', [QuestionController::class, 'review'])->name('review');
        Route::post('/{revision}/publicar', [QuestionController::class, 'publish'])->name('publish');
    });
