<?php

use Illuminate\Support\Facades\Route;
use Webkul\Business\Http\Controllers\CompanyController;
use Webkul\Business\Http\Controllers\WorkspaceController;

Route::middleware(['web', 'admin_locale', 'user'])
    ->prefix(trim(config('app.admin_path', 'admin'), '/'))
    ->group(function () {
        Route::get('settings/company', [CompanyController::class, 'edit'])->name('admin.settings.company.edit');
        Route::put('settings/company', [CompanyController::class, 'update'])->name('admin.settings.company.update');

        Route::prefix('business-workspace')->name('admin.business_workspace.')->controller(WorkspaceController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{workspaceId}', 'board')->whereNumber('workspaceId')->name('board');
            Route::get('/{workspaceId}/leads/create', 'create')->whereNumber('workspaceId')->name('leads.create');
            Route::post('/{workspaceId}/leads', 'store')->whereNumber('workspaceId')->name('leads.store');
            Route::get('/{workspaceId}/leads/{entryId}', 'show')->whereNumber(['workspaceId', 'entryId'])->name('leads.show');
            Route::put('/{workspaceId}/leads/{entryId}', 'update')->whereNumber(['workspaceId', 'entryId'])->name('leads.update');
        });
    });
