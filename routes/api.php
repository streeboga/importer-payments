<?php

declare(strict_types=1);

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\BankDashboardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DealCreationController;
use App\Http\Controllers\PaymentStatusController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', DashboardController::class);
Route::post('/deals', DealCreationController::class);
Route::get('/payments/{payment}', PaymentStatusController::class);
Route::get('/bank/accounts', [BankDashboardController::class, 'accounts']);
Route::get('/bank/transactions', [BankDashboardController::class, 'transactions']);
Route::post('/bank/accounts/{exporter}/top-up', [BankDashboardController::class, 'topUp']);
Route::get('/settings', [SettingsController::class, 'show']);
Route::patch('/settings/exchange-rate', [SettingsController::class, 'updateExchangeRate']);
Route::patch('/settings/fake-bank', [SettingsController::class, 'updateFakeBank']);
Route::get('/activity', ActivityController::class);
