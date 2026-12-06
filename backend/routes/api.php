<?php

use App\Http\Controllers\Inventari\BatchController;
use App\Http\Controllers\Inventari\OfferController;
use App\Http\Controllers\Rishperndarja\RequestController;
use App\Http\Controllers\Rishperndarja\TransferController;
use Illuminate\Support\Facades\Route;

// ---- Moduli 1: Inventari ----
Route::get('/pharmacies/{pharmacyId}/batches', [BatchController::class, 'index']);
Route::post('/pharmacies/{pharmacyId}/batches', [BatchController::class, 'store']);
Route::get('/pharmacies/{pharmacyId}/near-expiry', [BatchController::class, 'nearExpiry']);
Route::get('/offers', [OfferController::class, 'index']);

// ---- Moduli 2: Rishpërndarja ----
Route::post('/requests', [RequestController::class, 'store']);
Route::get('/requests/{id}', [RequestController::class, 'show']);
Route::post('/matches/{matchId}/accept', [RequestController::class, 'acceptMatch']);

Route::get('/transfers/{id}', [TransferController::class, 'show']);
Route::post('/transfers/{id}/courier', [TransferController::class, 'assignCourier']);
Route::post('/transfers/{id}/pick-up', [TransferController::class, 'pickUp']);
Route::post('/transfers/{id}/deliver', [TransferController::class, 'deliver']);
Route::post('/transfers/{id}/confirm', [TransferController::class, 'confirm']);
Route::post('/transfers/{id}/cancel', [TransferController::class, 'cancel']);
