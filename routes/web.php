<?php

use App\Http\Controllers\Catalog\CatalogController;
use App\Http\Controllers\Catalog\QuestionReportController;
use App\Http\Controllers\Editorial\EditorialMediaController;
use App\Http\Controllers\Editorial\QuestionController;
use App\Http\Controllers\Exam\ExamController;
use App\Http\Controllers\Practice\PracticeController;
use App\Http\Controllers\Privacy\PrivacyController;
use App\Http\Controllers\Review\ReviewController;
use App\Http\Controllers\Study\PersonalStudyController;
use App\Http\Controllers\Study\StudyMediaController;
use App\Http\Controllers\Study\StudySelectionController;
use App\Http\Middleware\EditorialLaboratory;
use App\Http\Middleware\EnsureAccountAccess;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('/estudar/{objetivo}/atividade/{atividade}', [StudySelectionController::class, 'activity'])
    ->middleware('cache.headers:private;no_store')->name('study.activity');
Route::get('/estudar/{objetivo?}/{profissao?}', [StudySelectionController::class, 'index'])->middleware('cache.headers:private;no_store')->name('study.selection');
Route::get('/questoes', CatalogController::class)->middleware('cache.headers:private;no_store')->name('catalog.index');
Route::get('/provas', [ExamController::class, 'library'])->middleware('cache.headers:private;no_store')->name('paper.index');
Route::get('/provas/edicao', [StudySelectionController::class, 'edition'])->middleware('cache.headers:private;no_store')->name('paper.edition');
Route::redirect('/provas/{paper}/{variant}', '/provas', 303);
Route::get('/questoes/{question:public_id}/denunciar', [QuestionReportController::class, 'create'])
    ->whereUuid('question')->name('catalog.report');
Route::post('/questoes/{question:public_id}/denunciar', [QuestionReportController::class, 'store'])
    ->whereUuid('question')->middleware('throttle:question-reports')->name('catalog.report.store');
Route::post('/treino', [PracticeController::class, 'start'])->middleware('throttle:practice-starts')->name('practice.start');
Route::get('/treinos', [PracticeController::class, 'index'])->middleware('cache.headers:private;no_store')->name('practice.index');
Route::get('/treino/{session}', [PracticeController::class, 'show'])->whereUuid('session')
    ->middleware('cache.headers:private;no_store')->name('practice.show');
Route::post('/treino/{session}/encerrar', [PracticeController::class, 'abandon'])->whereUuid('session')->name('practice.abandon');
Route::get('/estudo/{mode}/{session}/questoes/{position}/denunciar', [QuestionReportController::class, 'studyCreate'])
    ->whereIn('mode', ['treino', 'simulado'])->whereUuid('session')->where('position', '[1-9][0-9]{0,2}')
    ->middleware('cache.headers:private;no_store')->name('study.report');
Route::post('/estudo/{mode}/{session}/questoes/{position}/denunciar', [QuestionReportController::class, 'studyStore'])
    ->whereIn('mode', ['treino', 'simulado'])->whereUuid('session')->where('position', '[1-9][0-9]{0,2}')
    ->middleware('throttle:question-reports')->name('study.report.store');
Route::get('/midia/{mode}/{session}/{position}/{scope}/{asset}', StudyMediaController::class)
    ->whereIn('mode', ['treino', 'simulado'])->whereUuid(['session', 'asset'])->where('position', '[1-9][0-9]{0,2}')
    ->whereIn('scope', ['questao', 'explicacao'])->middleware('cache.headers:private;no_store')->name('study.media');

Route::view('/conta', 'account')
    ->middleware(['auth', EnsureAccountAccess::class, 'cache.headers:private;no_store'])
    ->name('account');
Route::view('/conta/configuracoes', 'account-settings')
    ->middleware(['auth', EnsureAccountAccess::class, 'cache.headers:private;no_store'])
    ->name('account.settings');

Route::view('/conta/seguranca', 'auth.security')
    ->middleware(['auth', EnsureAccountAccess::class, 'password.confirm', 'cache.headers:private;no_store'])
    ->name('security.index');

Route::middleware(['auth', EnsureAccountAccess::class, 'password.confirm', 'cache.headers:private;no_store'])
    ->prefix('conta/dados')->name('privacy.')->group(function (): void {
        Route::get('/', [PrivacyController::class, 'index'])->name('index');
        Route::post('/exportar', [PrivacyController::class, 'requestExport'])->name('export');
        Route::get('/arquivo/{export:public_id}', [PrivacyController::class, 'download'])->whereUuid('export')->name('download');
        Route::post('/excluir', [PrivacyController::class, 'requestErasure'])->name('erase');
    });

Route::middleware(['auth', EnsureAccountAccess::class, 'cache.headers:private;no_store'])->name('study.')->group(function (): void {
    Route::get('/historico', [PersonalStudyController::class, 'history'])->name('history');
    Route::get('/desempenho', [PersonalStudyController::class, 'performance'])->name('performance');
    Route::get('/favoritos', [PersonalStudyController::class, 'bookmarks'])->name('bookmarks');
    Route::post('/favoritos/{question:public_id}', [PersonalStudyController::class, 'saveBookmark'])
        ->whereUuid('question')->name('bookmarks.store');
    Route::delete('/favoritos/{question:public_id}', [PersonalStudyController::class, 'removeBookmark'])
        ->whereUuid('question')->name('bookmarks.destroy');
    Route::get('/erros', [PersonalStudyController::class, 'errors'])->name('errors');
    Route::post('/erros/{question:public_id}/resolver', [PersonalStudyController::class, 'resolve'])
        ->whereUuid('question')->name('errors.resolve');
});

$examAccess = config('questions.preview_papers') ? [] : ['auth', EnsureAccountAccess::class];
Route::middleware([...$examAccess, 'cache.headers:private;no_store'])->name('exam.')->group(function (): void {
    Route::get('/simulados', [ExamController::class, 'index'])->name('index');
    Route::post('/simulados', [ExamController::class, 'start'])->middleware('throttle:practice-starts')->name('start');
    Route::get('/simulados/{session}', [ExamController::class, 'show'])->whereUuid('session')->name('show');
});

Route::middleware(['auth', EnsureAccountAccess::class, 'cache.headers:private;no_store'])->prefix('revisoes')->name('review.')->group(function (): void {
    Route::get('/', [ReviewController::class, 'index'])->name('index');
    Route::post('/', [ReviewController::class, 'start'])->name('start');
    Route::post('/{question:public_id}/suspender', [ReviewController::class, 'suspend'])->whereUuid('question')->name('suspend');
    Route::post('/{question:public_id}/reativar', [ReviewController::class, 'reactivate'])->whereUuid('question')->name('reactivate');
});

Route::middleware(['auth', 'verified', EditorialLaboratory::class])
    ->prefix('editorial')
    ->name('editorial.')
    ->group(function (): void {
        Route::get('/', [QuestionController::class, 'index'])->name('index');
        Route::get('/novo', [QuestionController::class, 'create'])->name('create');
        Route::get('/imagens', [EditorialMediaController::class, 'create'])->name('media.create');
        Route::post('/imagens', [EditorialMediaController::class, 'store'])->middleware('throttle:15,1')->name('media.store');
        Route::get('/{revision}/imagens/{asset}', [EditorialMediaController::class, 'show'])
            ->whereUuid('asset')->middleware('cache.headers:private;no_store')->name('media.show');
        Route::post('/{revision}/imagens/{asset}/retirar', [EditorialMediaController::class, 'withdraw'])
            ->whereUuid('asset')->name('media.withdraw');
        Route::get('/denuncias', [QuestionReportController::class, 'index'])->middleware('cache.headers:private;no_store')->name('reports');
        Route::post('/denuncias/{report}/resolver', [QuestionReportController::class, 'resolve'])->name('reports.resolve');
        Route::delete('/denuncias/{report}/texto', [QuestionReportController::class, 'redact'])->name('reports.redact');
        Route::post('/', [QuestionController::class, 'store'])->name('store');
        Route::get('/{revision}', [QuestionController::class, 'show'])->name('show');
        Route::get('/{revision}/editar', [QuestionController::class, 'edit'])->name('edit');
        Route::put('/{revision}', [QuestionController::class, 'update'])->name('update');
        Route::post('/{revision}/enviar', [QuestionController::class, 'submit'])->name('submit');
        Route::post('/{revision}/parecer', [QuestionController::class, 'review'])->name('review');
        Route::post('/{revision}/publicar', [QuestionController::class, 'publish'])->name('publish');
        Route::post('/{revision}/nova-revisao', [QuestionController::class, 'revise'])->name('revise');
        Route::post('/{revision}/anular', [QuestionController::class, 'annul'])->name('annul');
        Route::post('/{revision}/retirar', [QuestionController::class, 'withdraw'])->name('withdraw');
    });
