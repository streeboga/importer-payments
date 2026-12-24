<?php

declare(strict_types=1);

use App\Http\Controllers\FakeBankTransferController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/deals/{deal}/pay', PaymentController::class);

if (app()->environment(['local', 'testing'])) {
    Route::post('/fake-bank/transfers', FakeBankTransferController::class);
    Route::get('/fake-bank/transfers/{idempotencyKey}', [FakeBankTransferController::class, 'show']);
}
