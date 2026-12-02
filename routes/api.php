<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ExternalQuizResultController;

/*
|--------------------------------------------------------------------------
| Laluan API — Titik Akhir Integrasi AINTIMSystem
|--------------------------------------------------------------------------
*/

Route::prefix('external')->middleware('verify_external_token')->group(function () {
    Route::post('/quiz-result', [ExternalQuizResultController::class, 'submitQuizResult']);
});
