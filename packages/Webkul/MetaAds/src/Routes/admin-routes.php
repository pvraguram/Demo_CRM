<?php

use Illuminate\Support\Facades\Route;
use Webkul\MetaAds\Http\Controllers\Admin\MetaAdsController;

Route::group([
    'middleware' => ['web', 'admin_locale', 'user'],
    'prefix' => trim(env('APP_ADMIN_PATH', 'admin'), '/').'/settings/meta-ads',
], function () {
    Route::get('/', [MetaAdsController::class, 'index'])->name('admin.settings.meta_ads.index');

    Route::post('/accounts', [MetaAdsController::class, 'storeAccount'])->name('admin.settings.meta_ads.accounts.store');
    Route::post('/accounts/{id}/test', [MetaAdsController::class, 'testAccount'])->name('admin.settings.meta_ads.accounts.test');
    Route::post('/accounts/{id}/subscribe', [MetaAdsController::class, 'subscribeAccount'])->name('admin.settings.meta_ads.accounts.subscribe');
    Route::post('/accounts/{id}/sync-forms', [MetaAdsController::class, 'syncForms'])->name('admin.settings.meta_ads.accounts.sync_forms');
    Route::delete('/accounts/{id}', [MetaAdsController::class, 'destroyAccount'])->name('admin.settings.meta_ads.accounts.destroy');

    Route::get('/forms/{id}/edit', [MetaAdsController::class, 'editForm'])->name('admin.settings.meta_ads.forms.edit');
    Route::put('/forms/{id}', [MetaAdsController::class, 'updateForm'])->name('admin.settings.meta_ads.forms.update');
    Route::post('/forms/{id}/sync-leads', [MetaAdsController::class, 'syncFormLeads'])->name('admin.settings.meta_ads.forms.sync_leads');

    Route::post('/leads/assign-queued', [MetaAdsController::class, 'assignQueued'])->name('admin.settings.meta_ads.leads.assign_queued');
    Route::post('/leads/{id}/retry', [MetaAdsController::class, 'retryLead'])->name('admin.settings.meta_ads.leads.retry');
});
