<?php

use App\Http\Controllers\FakeBankTransferController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/fake-bank/transfers', FakeBankTransferController::class);
