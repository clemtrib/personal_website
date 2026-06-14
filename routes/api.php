<?php

use App\Http\Controllers\StripeWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/* Stripe webhooks — pas de CSRF ni d'auth */
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle']);

/* Cashier webhook (abonnements) */
Route::post('/stripe/cashier-webhook', '\Laravel\Cashier\Http\Controllers\WebhookController@handleWebhook');
