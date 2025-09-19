<?php

use App\Http\Controllers\Webhook\StripeController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/stripe', StripeController::class);
