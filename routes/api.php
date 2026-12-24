<?php

declare(strict_types=1);

use App\Http\Controllers\BankDashboardController;
use App\Http\Controllers\DealCreationController;
use Illuminate\Support\Facades\Route;

Route::post('/deals', DealCreationController::class);
Route::post('/bank/accounts/{exporter}/top-up', [BankDashboardController::class, 'topUp']);
