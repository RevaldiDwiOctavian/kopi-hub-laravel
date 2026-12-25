<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffSessionController;
use App\Http\Controllers\TableController;
use App\Http\Middleware\EnsureUserTokenVersionMatches;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');
Route::get('/login', [StaffSessionController::class, 'create'])->middleware('guest')->name('login');
Route::post('/login', [StaffSessionController::class, 'store'])->middleware(['guest', 'throttle:6,1'])->name('staff.login');
Route::get('/q/{qrToken}', [TableController::class, 'scan'])->where('qrToken', '[a-f0-9]{64}')
    ->middleware('throttle:60,1')->name('tables.scan');

Route::middleware(['auth', EnsureUserTokenVersionMatches::class])->group(function (): void {
    Route::post('/logout', [StaffSessionController::class, 'destroy'])->name('staff.logout');
    Route::get('/staff', [OutletController::class, 'workspace'])->name('staff.workspace');

    Route::post('/pos/service-status', [OutletController::class, 'serviceStatus'])->name('pos.service-status');
    Route::patch('/pos/catalog/availability', [AvailabilityController::class, 'update'])->name('pos.availability');
    Route::patch('/kds/catalog/availability', [AvailabilityController::class, 'update'])->name('kds.availability');
    Route::post('/pos/approvals', [ApprovalController::class, 'store'])->middleware('idempotent')->name('pos.approvals');

    Route::prefix('manager')->name('manager.')->group(function (): void {
        Route::get('/outlet/settings', [OutletController::class, 'workspace'])->defaults('panel', 'settings')->name('settings.index');
        Route::get('/staff', [OutletController::class, 'workspace'])->defaults('panel', 'people')->name('staff.index');
        Route::get('/tables', [OutletController::class, 'workspace'])->defaults('panel', 'tables')->name('tables.index');
        Route::get('/catalog', [OutletController::class, 'workspace'])->defaults('panel', 'catalog')->name('catalog.index');
        Route::get('/approvals', [OutletController::class, 'workspace'])->defaults('panel', 'approvals')->name('approvals.index');
        Route::get('/audit-logs', [OutletController::class, 'workspace'])->defaults('panel', 'audit')->name('audit.index');

        Route::put('/outlet/settings', [OutletController::class, 'update'])->name('settings.update');

        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::patch('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{staff}/revoke-sessions', [StaffController::class, 'revoke'])->name('staff.revoke');

        Route::post('/tables', [TableController::class, 'store'])->name('tables.store');
        Route::patch('/tables/{table}', [TableController::class, 'update'])->name('tables.update');
        Route::get('/tables/{table}/print', [TableController::class, 'printable'])->name('tables.printable');
        Route::post('/tables/{table}/rotate-qr', [TableController::class, 'rotate'])->name('tables.rotate');

        Route::post('/catalog/{entity}', [CatalogController::class, 'save'])
            ->whereIn('entity', ['categories', 'products', 'modifier-groups', 'modifier-options'])->name('catalog.store');
        Route::patch('/catalog/{entity}/{id}', [CatalogController::class, 'save'])->whereNumber('id')
            ->whereIn('entity', ['categories', 'products', 'modifier-groups', 'modifier-options'])->name('catalog.update');

        Route::post('/approvals/{approval}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('/approvals/{approval}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');
    });
});
