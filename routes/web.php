<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\KostController as AdminKostController;
use App\Http\Controllers\Admin\ManagerController;
use App\Http\Controllers\Admin\PaymentChannelController as AdminPaymentChannelController;
use App\Http\Controllers\Admin\PlanOrderController as AdminPlanOrderController;
use App\Http\Controllers\Auth\ActivationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Manage\FacilityController;
use App\Http\Controllers\Manage\ImportController;
use App\Http\Controllers\Manage\KostController;
use App\Http\Controllers\Manage\ManageHomeController;
use App\Http\Controllers\Manage\PaymentChannelController as ManagePaymentChannelController;
use App\Http\Controllers\Manage\PaymentController as ManagePaymentController;
use App\Http\Controllers\Manage\ReportController;
use App\Http\Controllers\Manage\ResidentFieldController;
use App\Http\Controllers\Manage\RoomController;
use App\Http\Controllers\Manage\ScanController;
use App\Http\Controllers\PublicSite\KostController as PublicKostController;
use App\Http\Controllers\PublicSite\PlanOrderController as PublicPlanOrderController;
use App\Http\Controllers\PublicSite\ReceiptController as PublicReceiptController;
use App\Http\Controllers\Resident\BookingController;
use App\Http\Controllers\Resident\DashboardController as ResidentDashboardController;
use App\Http\Controllers\Resident\DocumentController;
use App\Http\Controllers\Resident\InvoiceController as ResidentInvoiceController;
use App\Http\Controllers\Resident\PaymentController as ResidentPaymentController;
use App\Http\Controllers\Resident\SubscriptionController;
use App\Http\Controllers\RoomImageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicKostController::class, 'index'])->name('home');
Route::get('/kos/{kost:slug}', [PublicKostController::class, 'show'])->name('public.kosts.show');
Route::get('/bukti/{receipt:public_code}', [PublicReceiptController::class, 'show'])->name('receipts.show');

Route::get('/pesan/{plan}', [PublicPlanOrderController::class, 'create'])
    ->whereNumber('plan')
    ->name('public.orders.create');
Route::post('/pesan', [PublicPlanOrderController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('public.orders.store');
Route::get('/pesanan/{order:code}', [PublicPlanOrderController::class, 'show'])
    ->name('public.orders.show');
Route::post('/pesanan/{order:code}/bukti', [PublicPlanOrderController::class, 'storeProof'])
    ->middleware('throttle:10,1')
    ->name('public.orders.proof');

Route::get('/aktivasi/{token}', [ActivationController::class, 'edit'])->name('activation.edit');
Route::post('/aktivasi/{token}', [ActivationController::class, 'update'])
    ->middleware('throttle:6,1')
    ->name('activation.update');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/account/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'role:super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::resource('managers', ManagerController::class)->except(['show', 'destroy']);
        Route::get('kosts', [AdminKostController::class, 'index'])->name('kosts.index');
        Route::resource('channels', AdminPaymentChannelController::class)->except(['show', 'destroy']);
        Route::put('channels/{channel}/deactivate', [AdminPaymentChannelController::class, 'deactivate'])
            ->name('channels.deactivate');

        Route::get('orders', [AdminPlanOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}/proof', [AdminPlanOrderController::class, 'proof'])->name('orders.proof');
        Route::put('orders/{order}/approve', [AdminPlanOrderController::class, 'approve'])->name('orders.approve');
        Route::put('orders/{order}/reject', [AdminPlanOrderController::class, 'reject'])->name('orders.reject');
        Route::get('orders/{order}', [AdminPlanOrderController::class, 'show'])->name('orders.show');
    });

Route::middleware(['auth', 'role:manager'])
    ->prefix('manage')
    ->name('manage.')
    ->group(function () {
        Route::get('/', [ManageHomeController::class, 'index'])->name('dashboard');
        Route::post('/kosts', [KostController::class, 'store'])->name('kosts.store');

        Route::middleware('kost.owner')
            ->prefix('kosts/{kost}')
            ->name('kosts.')
            ->group(function () {
                Route::get('/', [KostController::class, 'show'])->name('show');
                Route::get('/edit', [KostController::class, 'edit'])->name('edit');
                Route::put('/', [KostController::class, 'update'])->name('update');

                Route::get('/rooms/bulk-create', [RoomController::class, 'bulkCreate'])->name('rooms.bulk-create');
                Route::post('/rooms/bulk-create', [RoomController::class, 'bulkStore'])->name('rooms.bulk-store');
                Route::resource('rooms', RoomController::class)->except(['show']);

                Route::get('/facilities', [FacilityController::class, 'index'])->name('facilities.index');
                Route::post('/facilities', [FacilityController::class, 'storeShared'])->name('facilities.shared.store');
                Route::put('/facilities/{facility}', [FacilityController::class, 'updateShared'])->name('facilities.shared.update');
                Route::delete('/facilities/{facility}', [FacilityController::class, 'destroyShared'])->name('facilities.shared.destroy');
                Route::post('/services', [FacilityController::class, 'storeService'])->name('services.store');
                Route::put('/services/{service}', [FacilityController::class, 'updateService'])->name('services.update');
                Route::delete('/services/{service}', [FacilityController::class, 'destroyService'])->name('services.destroy');

                Route::resource('fields', ResidentFieldController::class)->except(['show', 'create', 'edit']);

                Route::get('/channels', [ManagePaymentChannelController::class, 'index'])->name('channels.index');
                Route::get('/channels/create', [ManagePaymentChannelController::class, 'create'])->name('channels.create');
                Route::post('/channels', [ManagePaymentChannelController::class, 'store'])->name('channels.store');
                Route::put('/channels/catalog', [ManagePaymentChannelController::class, 'saveCatalog'])->name('channels.catalog');
                Route::get('/channels/{channel}/edit', [ManagePaymentChannelController::class, 'edit'])->name('channels.edit');
                Route::put('/channels/{channel}', [ManagePaymentChannelController::class, 'update'])->name('channels.update');
                Route::put('/channels/{channel}/deactivate', [ManagePaymentChannelController::class, 'deactivate'])->name('channels.deactivate');

                Route::get('/payments', [ManagePaymentController::class, 'index'])->name('payments.index');
                Route::get('/payments/{payment}/proof', [ManagePaymentController::class, 'proof'])->name('payments.proof');
                Route::get('/payments/{payment}', [ManagePaymentController::class, 'show'])->name('payments.show');
                Route::put('/payments/{payment}/approve', [ManagePaymentController::class, 'approve'])->name('payments.approve');
                Route::put('/payments/{payment}/reject', [ManagePaymentController::class, 'reject'])->name('payments.reject');
                Route::put('/payments/{payment}/mark-paid', [ManagePaymentController::class, 'markPaid'])->name('payments.mark-paid');
                Route::post('/payments/{payment}/resend', [ManagePaymentController::class, 'resend'])->name('payments.resend');

                Route::get('/scan', [ScanController::class, 'index'])->name('scan.index');
                Route::post('/scan', [ScanController::class, 'store'])->name('scan.store');

                Route::get('/imports', [ImportController::class, 'index'])->name('imports.index');
                Route::post('/imports', [ImportController::class, 'store'])->name('imports.store');
                Route::get('/imports/{import}', [ImportController::class, 'show'])->name('imports.show');
                Route::post('/imports/{import}/confirm', [ImportController::class, 'confirm'])->name('imports.confirm');

                Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
                Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

                Route::get('/documents/{fieldValue}', [DocumentController::class, 'managerShow'])->name('documents.show');
            });
    });

Route::middleware(['auth', 'role:resident'])
    ->prefix('resident')
    ->name('resident.')
    ->group(function () {
        Route::get('/', [ResidentDashboardController::class, 'index'])->name('dashboard');

        Route::get('/book/{kost}', [BookingController::class, 'identity'])->name('book.identity');
        Route::post('/book/{kost}/identity', [BookingController::class, 'storeIdentity'])->name('book.identity.store');
        Route::get('/book/{kost}/room', [BookingController::class, 'room'])->name('book.room');
        Route::post('/book/{kost}/room', [BookingController::class, 'storeRoom'])->name('book.room.store');
        Route::get('/book/{kost}/services', [BookingController::class, 'services'])->name('book.services');
        Route::post('/book/{kost}/services', [BookingController::class, 'storeServices'])->name('book.services.store');
        Route::get('/book/{kost}/period', [BookingController::class, 'period'])->name('book.period');
        Route::post('/book/{kost}/period', [BookingController::class, 'storePeriod'])->name('book.period.store');
        Route::get('/book/{kost}/review', [BookingController::class, 'review'])->name('book.review');
        Route::get('/book/{kost}/payment', [BookingController::class, 'payment'])->name('book.payment');
        Route::post('/book/{kost}/payment', [BookingController::class, 'storePayment'])->name('book.payment.store');
        Route::get('/book/{kost}/confirm', [BookingController::class, 'confirmation'])->name('book.confirmation');
        Route::post('/book/{kost}/confirm', [BookingController::class, 'confirm'])->name('book.confirm');

        Route::get('/invoices', [ResidentInvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [ResidentInvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/invoices/{invoice}/receipt', [ResidentInvoiceController::class, 'receipt'])->name('invoices.receipt');
        Route::post('/invoices/{invoice}/payments', [ResidentPaymentController::class, 'store'])->name('invoices.payments.store');
        Route::get('/payments/{payment}/proof', [ResidentPaymentController::class, 'proof'])->name('payments.proof');

        Route::post('/subscriptions', [SubscriptionController::class, 'store'])->name('subscriptions.store');
        Route::put('/subscriptions/{subscription}/stop', [SubscriptionController::class, 'stop'])->name('subscriptions.stop');

        Route::get('/documents/{fieldValue}', [DocumentController::class, 'show'])->name('documents.show');
    });

Route::get('/rooms/{room}/image', RoomImageController::class)->name('rooms.image');
