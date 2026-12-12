<?php

use Illuminate\Support\Facades\Route;
use Webkul\Business\Http\Controllers\BusinessController;

Route::middleware(['web', 'admin_locale', 'user'])
    ->prefix(trim(env('APP_ADMIN_PATH', 'admin'), '/').'/settings/businesses')
    ->name('admin.settings.businesses.')
    ->controller(BusinessController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::post('/{id}/archive', 'archive')->whereNumber('id')->name('archive');
        Route::post('/{id}/restore', 'restore')->whereNumber('id')->name('restore');
    });
