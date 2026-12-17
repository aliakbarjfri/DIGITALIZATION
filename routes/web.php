<?php

use App\Http\Controllers\DigitalizationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DigitalizationController::class, 'dashboard'])->name('dashboard');
Route::get('/leanmedia', [DigitalizationController::class, 'catalog'])->name('areas.index');
Route::get('/models/{model}', [DigitalizationController::class, 'detail'])->whereNumber('model')->name('media.show');
Route::get('/media-documents/{document}', [DigitalizationController::class, 'downloadDocument'])->whereNumber('document')->name('media.documents.open');
Route::get('/media-documents/{document}/info', [DigitalizationController::class, 'documentInfo'])->whereNumber('document')->name('media.documents.info');
Route::get('/media-documents/{document}/pages/{page}', [DigitalizationController::class, 'documentPage'])->whereNumber('document')->whereNumber('page')->name('media.documents.page');

Route::prefix('management')->name('management.')->controller(DigitalizationController::class)->group(function () {
    Route::get('/', 'management')->name('index');
    Route::get('/models/{model}', 'manageModel')->whereNumber('model')->name('models.show');
    Route::post('/models/{model}/media-processes', 'storeModelMediaProcess')->whereNumber('model')->name('models.media-processes.store');
    Route::post('/models', 'storeModel')->name('models.store');
    Route::put('/models/{model}', 'updateModel')->whereNumber('model')->name('models.update');
    Route::delete('/models/{model}', 'destroyModel')->whereNumber('model')->name('models.destroy');
    Route::post('/models/{model}/processes', 'attachProcess')->whereNumber('model')->name('models.processes.store');
    Route::delete('/model-processes/{modelProcess}', 'detachProcess')->whereNumber('modelProcess')->name('model-processes.destroy');
    Route::post('/media-types', 'storeMedia')->name('media.store');
    Route::put('/media-types/{media}', 'updateMedia')->whereNumber('media')->name('media.update');
    Route::delete('/media-types/{media}', 'destroyMedia')->whereNumber('media')->name('media.destroy');
    Route::post('/processes', 'storeProcess')->name('processes.store');
    Route::put('/processes/{process}', 'updateProcess')->whereNumber('process')->name('processes.update');
    Route::delete('/processes/{process}', 'destroyProcess')->whereNumber('process')->name('processes.destroy');
    Route::post('/model-processes/{modelProcess}/documents', 'storeDocument')->whereNumber('modelProcess')->name('documents.store');
    Route::put('/documents/{document}', 'updateDocument')->whereNumber('document')->name('documents.update');
    Route::delete('/documents/{document}', 'destroyDocument')->whereNumber('document')->name('documents.destroy');
    Route::put('/documents/{document}/page-process-names/{page}', 'updatePageProcessName')->whereNumber('document')->whereNumber('page')->name('documents.page-process-names.update');
    Route::post('/documents/{document}/page-videos', 'storePageVideo')->whereNumber('document')->name('documents.page-videos.store');
    Route::delete('/page-videos/{pageVideo}', 'destroyPageVideo')->whereNumber('pageVideo')->name('page-videos.destroy');
    Route::post('/model-processes/{modelProcess}/steps', 'storeStep')->whereNumber('modelProcess')->name('steps.store');
    Route::put('/steps/{step}', 'updateStep')->whereNumber('step')->name('steps.update');
    Route::delete('/steps/{step}', 'destroyStep')->whereNumber('step')->name('steps.destroy');
});

Route::prefix('media')->name('media.')->controller(DigitalizationController::class)->group(function () {
    Route::get('/oib', fn (\Illuminate\Http\Request $request) => app(DigitalizationController::class)->mediaIndex($request, 'OIB'))->name('oib.index');
    Route::get('/oib/{oib}/download', 'downloadDocument')->whereNumber('oib')->name('oib.download');
    Route::get('/oib/{oib}/page/{page}', 'redirectDocumentPage')->whereNumber('oib')->whereNumber('page')->name('oib.page');
    Route::get('/swcs', fn (\Illuminate\Http\Request $request) => app(DigitalizationController::class)->mediaIndex($request, 'SWCS'))->name('swcs.index');
    Route::get('/videos', fn (\Illuminate\Http\Request $request) => app(DigitalizationController::class)->mediaIndex($request, 'VIDEO'))->name('videos.index');
    Route::get('/ccqp', fn (\Illuminate\Http\Request $request) => app(DigitalizationController::class)->mediaIndex($request, 'CCQP'))->name('ccqp.index');
    Route::get('/bpfc', fn (\Illuminate\Http\Request $request) => app(DigitalizationController::class)->mediaIndex($request, 'BPFC'))->name('bpfc.index');
});
