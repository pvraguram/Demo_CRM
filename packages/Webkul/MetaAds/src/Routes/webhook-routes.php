<?php

use Illuminate\Support\Facades\Route;
use Webkul\MetaAds\Http\Controllers\WebhookController;

Route::group([
    'middleware' => ['api', 'throttle:120,1'],
    'prefix' => 'api/webhooks/meta-ads',
], function () {
    Route::get('/', [WebhookController::class, 'verify'])->name('meta_ads.webhook.verify');
    Route::post('/', [WebhookController::class, 'handle'])->name('meta_ads.webhook.handle');
});
