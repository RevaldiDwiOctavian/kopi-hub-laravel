<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\CashDrawerController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\GuestOrderController;
use App\Http\Controllers\GuestQrisController;
use App\Http\Controllers\ManagerReportController;
use App\Http\Controllers\OrderCorrectionController;
use App\Http\Controllers\OrderRecoveryController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\OutletPaymentDeadlineController;
use App\Http\Controllers\PilotMetricsController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PosPaymentController;
use App\Http\Controllers\ProductionBoardController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\ScreenChannelController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffSessionController;
use App\Http\Controllers\TableController;
use App\Http\Middleware\EnsureUserTokenVersionMatches;
use App\Http\Middleware\ResolveGuestTableSession;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');
Route::get('/login', [StaffSessionController::class, 'create'])->middleware('guest')->name('login');
Route::post('/login', [StaffSessionController::class, 'store'])->middleware(['guest', 'throttle:6,1'])->name('staff.login');
Route::get('/q/{qrToken}', [TableController::class, 'scan'])->where('qrToken', '[a-f0-9]{64}')
    ->middleware('throttle:60,1')->block()->name('tables.scan');
Route::get('/menu', [TableController::class, 'menu'])->middleware(ResolveGuestTableSession::class)
    ->block()->name('guest.menu');
Route::post('/orders/quote', [GuestOrderController::class, 'quote'])
    ->middleware(['throttle:guest-checkout', ResolveGuestTableSession::class])->block()->name('guest.orders.quote');
Route::post('/orders', [GuestOrderController::class, 'store'])
    ->middleware(['throttle:guest-checkout', ResolveGuestTableSession::class, 'idempotent'])->block()->name('guest.orders.store');
Route::get('/orders/{order:public_id}', [GuestOrderController::class, 'show'])->block()->name('guest.orders.show');
Route::middleware('throttle:guest-checkout')->group(function (): void {
    Route::post('/orders/{order:public_id}/qris', [GuestQrisController::class, 'start'])
        ->middleware('idempotent')->block()->name('guest.orders.qris.start');
    Route::get('/orders/{order:public_id}/qris', [GuestQrisController::class, 'show'])
        ->block()->name('guest.orders.qris.show');
    Route::post('/orders/{order:public_id}/qris/simulate-paid', [GuestQrisController::class, 'simulatePaid'])
        ->block()->name('guest.orders.qris.simulate-paid');
    Route::post('/orders/{order:public_id}/qris/reconcile', [GuestQrisController::class, 'reconcile'])
        ->block()->name('guest.orders.qris.reconcile');
});
Route::get('/orders/{order:public_id}/receipt', [ReceiptController::class, 'guest'])->block()->name('guest.orders.receipt');
Route::post('/orders/{order:public_id}/cancel', [OrderRecoveryController::class, 'cancel'])
    ->middleware('throttle:guest-checkout')->block()->name('guest.orders.cancel');
Route::post('/orders/{order:public_id}/reorder/quote', [OrderRecoveryController::class, 'guest'])
    ->middleware(['throttle:guest-checkout', ResolveGuestTableSession::class])->block()->name('guest.orders.reorder-quote');
Route::post('/orders/{order:public_id}/reorder', [OrderRecoveryController::class, 'guest'])
    ->middleware(['throttle:guest-checkout', ResolveGuestTableSession::class, 'idempotent'])->block()->name('guest.orders.reorder');
Route::post('/broadcasting/auth', ScreenChannelController::class)
    ->middleware('throttle:120,1')->block()->name('screens.authorize');

Route::middleware(['auth', EnsureUserTokenVersionMatches::class])->group(function (): void {
    Route::post('/logout', [StaffSessionController::class, 'destroy'])->name('staff.logout');
    Route::get('/staff', [OutletController::class, 'workspace'])->name('staff.workspace');
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::get('/pos/orders/{order:public_id}/receipt', [ReceiptController::class, 'pos'])->name('pos.orders.receipt');
    Route::post('/pos/orders/{order:public_id}/receipt/print', [ReceiptController::class, 'recordPrint'])
        ->middleware('throttle:30,1')->name('pos.orders.receipt-print');
    Route::post('/pos/orders/quote', [PosController::class, 'quote'])->name('pos.orders.quote');
    Route::post('/pos/orders', [PosController::class, 'store'])->middleware('idempotent')->name('pos.orders.store');
    Route::post('/pos/orders/{order:public_id}/reorder/quote', [OrderRecoveryController::class, 'pos'])->name('pos.orders.reorder-quote');
    Route::post('/pos/orders/{order:public_id}/reorder', [OrderRecoveryController::class, 'pos'])
        ->middleware('idempotent')->name('pos.orders.reorder');
    Route::post('/pos/orders/{order:public_id}/replacement', [OrderRecoveryController::class, 'pos'])
        ->middleware('idempotent')->name('pos.orders.replacement');
    Route::post('/pos/orders/{order:public_id}/correct-same-price', [OrderCorrectionController::class, 'store'])
        ->middleware('idempotent')->name('pos.orders.correct-same-price');
    Route::post('/pos/orders/{order:public_id}/start-payment', [PosPaymentController::class, 'start'])
        ->middleware('idempotent')->name('pos.orders.start-payment');
    Route::post('/pos/orders/{order:public_id}/confirm-payment', [PosPaymentController::class, 'confirm'])
        ->middleware('idempotent')->name('pos.orders.confirm-payment');
    Route::post('/pos/orders/{order:public_id}/resolve-review', [PosPaymentController::class, 'review'])
        ->middleware('idempotent')->name('pos.orders.resolve-review');
    Route::post('/pos/pay-at-outlet-deadline/extend', OutletPaymentDeadlineController::class)->middleware('idempotent')->name('pos.deadline.extend');
    Route::post('/pos/shifts/open', [CashDrawerController::class, 'open'])->name('pos.shifts.open');
    Route::post('/pos/shifts/movements', [CashDrawerController::class, 'movement'])->middleware('idempotent')->name('pos.shifts.movements');
    Route::post('/pos/shifts/close', [CashDrawerController::class, 'close'])->name('pos.shifts.close');
    Route::get('/kds', [ProductionBoardController::class, 'index'])->defaults('board', 'kds')->name('kds.index');
    Route::post('/kds/observations', [PilotMetricsController::class, 'seen'])->middleware('throttle:120,1')->name('kds.observe');
    Route::get('/delivery', [ProductionBoardController::class, 'index'])->defaults('board', 'delivery')->name('delivery.index');
    Route::get('/pos/production', [ProductionBoardController::class, 'index'])->defaults('board', 'pos')->name('pos.production');
    Route::post('/kds/tickets/{ticket:public_id}/{action}', [ProductionBoardController::class, 'kitchen'])
        ->whereIn('action', ['claim', 'ready', 'takeover'])->name('kds.tickets.action');
    Route::post('/kds/tickets/{ticket:public_id}/items/{ticketItem}/flag-issue', [ProductionBoardController::class, 'flagIssue'])
        ->whereNumber('ticketItem')->name('kds.tickets.flag-issue');
    Route::post('/delivery/tickets/{ticket:public_id}/{action}', [ProductionBoardController::class, 'delivery'])
        ->whereIn('action', ['claim', 'handoff', 'return-ready', 'deliver', 'takeover'])->name('delivery.tickets.action');
    Route::post('/delivery/tickets/{ticket:public_id}/resolve-withdrawal', [ProductionBoardController::class, 'resolveWithdrawal'])
        ->name('delivery.tickets.resolve-withdrawal');
    Route::post('/pos/production/{ticket:public_id}/move', [ProductionBoardController::class, 'move'])->name('pos.production.move');

    Route::post('/pos/service-status', [OutletController::class, 'serviceStatus'])->name('pos.service-status');
    Route::post('/pos/tables/{table}/clear-session', [TableController::class, 'clearSessions'])->name('pos.tables.clear-session');
    Route::patch('/pos/catalog/availability', [AvailabilityController::class, 'update'])->name('pos.availability');
    Route::patch('/kds/catalog/availability', [AvailabilityController::class, 'update'])->name('kds.availability');
    Route::post('/pos/approvals', [ApprovalController::class, 'store'])->middleware('idempotent')->name('pos.approvals');
    Route::post('/pos/refunds/{refund:public_id}/start-disbursement', [RefundController::class, 'start'])->middleware('idempotent')->name('pos.refunds.start');
    Route::post('/pos/refunds/{refund:public_id}/disburse', [RefundController::class, 'disburse'])->name('pos.refunds.disburse');
    Route::post('/pos/refunds/{refund:public_id}/resolve-disbursement', [RefundController::class, 'resolve'])->name('pos.refunds.resolve');

    Route::prefix('manager')->name('manager.')->group(function (): void {
        Route::get('/outlet/settings', [OutletController::class, 'workspace'])->defaults('panel', 'settings')->name('settings.index');
        Route::get('/staff', [OutletController::class, 'workspace'])->defaults('panel', 'people')->name('staff.index');
        Route::get('/tables', [OutletController::class, 'workspace'])->defaults('panel', 'tables')->name('tables.index');
        Route::get('/catalog', [OutletController::class, 'workspace'])->defaults('panel', 'catalog')->name('catalog.index');
        Route::get('/approvals', [OutletController::class, 'workspace'])->defaults('panel', 'approvals')->name('approvals.index');
        Route::get('/audit-logs', [OutletController::class, 'workspace'])->defaults('panel', 'audit')->name('audit.index');
        Route::get('/reports/shifts', [ManagerReportController::class, 'shifts'])->name('reports.shifts');
        Route::get('/reports/pilot-metrics', [PilotMetricsController::class, 'index'])->name('reports.pilot-metrics');
        Route::post('/reports/pilot-metrics/queue', [PilotMetricsController::class, 'recordQueue'])->middleware('idempotent')->name('reports.record-queue');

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
