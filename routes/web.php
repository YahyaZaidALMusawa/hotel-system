<?php

use App\Presentation\Http\Controllers\AdminController;
use App\Presentation\Http\Controllers\AuthController;
use App\Presentation\Http\Controllers\BillingController;
use App\Presentation\Http\Controllers\BookingController;
use App\Presentation\Http\Controllers\CancellationController;
use App\Presentation\Http\Controllers\CustomerController;
use App\Presentation\Http\Controllers\DashboardController;
use App\Presentation\Http\Controllers\RoomController;
use App\Presentation\Http\Controllers\StayOperationsController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth.hotel'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Slice 2: Rooms, Types, Statuses, Seasons
    Route::get('/rooms', [RoomController::class, 'index'])->middleware('perm:rooms.view')->name('rooms.index');
    Route::post('/rooms', [RoomController::class, 'storeRoom'])->middleware('perm:rooms.manage')->name('rooms.store');
    Route::put('/rooms/{roomId}', [RoomController::class, 'updateRoom'])->middleware('perm:rooms.manage')->name('rooms.update');
    Route::post('/room-types', [RoomController::class, 'storeRoomType'])->middleware('perm:rooms.manage')->name('room-types.store');
    Route::post('/seasons', [RoomController::class, 'storeSeason'])->middleware('perm:seasons.manage')->name('seasons.store');
    Route::post('/seasons/room-price', [RoomController::class, 'setSeasonalPrice'])->middleware('perm:seasons.manage')->name('seasons.room-price');
    Route::get('/api/rooms/available', [RoomController::class, 'availableJson'])->middleware('perm:rooms.view')->name('rooms.available-json');

    // Slice 3: Customers & Bookings & Check-in & Notifications
    Route::get('/customers', [CustomerController::class, 'index'])->middleware('perm:customers.view')->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->middleware('perm:customers.manage')->name('customers.store');
    Route::put('/customers/{customerId}', [CustomerController::class, 'update'])->middleware('perm:customers.manage')->name('customers.update');

    Route::get('/bookings', [BookingController::class, 'index'])->middleware('perm:bookings.view')->name('bookings.index');
    Route::get('/bookings/create', [BookingController::class, 'create'])->middleware('perm:bookings.create')->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->middleware('perm:bookings.create')->name('bookings.store');
    Route::get('/bookings/{bookingId}', [BookingController::class, 'show'])->middleware('perm:bookings.view')->name('bookings.show');
    Route::put('/bookings/{bookingId}', [BookingController::class, 'update'])->middleware('perm:bookings.edit')->name('bookings.update');
    Route::post('/bookings/{bookingId}/check-in', [BookingController::class, 'checkIn'])->middleware('perm:checkin.execute')->name('bookings.check-in');

    // Slice 4: Stay Extensions, Room Transfers, Inspections
    Route::get('/operations', [StayOperationsController::class, 'index'])->middleware('perm:bookings.view')->name('operations.index');
    Route::post('/operations/extend', [StayOperationsController::class, 'extendStay'])->middleware('perm:stays.extend')->name('operations.extend');
    Route::post('/operations/transfer', [StayOperationsController::class, 'transferRoom'])->middleware('perm:rooms.transfer')->name('operations.transfer');
    Route::post('/operations/inspect', [StayOperationsController::class, 'recordInspection'])->middleware('perm:inspections.manage')->name('operations.inspect');
    Route::post('/operations/rooms/{roomId}/ready', [StayOperationsController::class, 'markRoomReady'])->middleware('perm:inspections.manage')->name('operations.room-ready');

    // Slice 5 & 6: External Services, Checkout/Invoices, Payments
    Route::get('/services', [BillingController::class, 'servicesIndex'])->middleware('perm:bookings.view')->name('services.index');
    Route::post('/service-types', [BillingController::class, 'storeServiceType'])->middleware('perm:services.manage')->name('service-types.store');
    Route::post('/service-invoices', [BillingController::class, 'storeServiceInvoice'])->middleware('perm:services.manage')->name('service-invoices.store');
    Route::post('/service-invoices/{serviceInvId}/settle', [BillingController::class, 'settleServiceInvoice'])->middleware('perm:services.manage')->name('service-invoices.settle');

    Route::get('/invoices', [BillingController::class, 'invoicesIndex'])->middleware('perm:invoices.view')->name('invoices.index');
    Route::post('/bookings/{bookingId}/check-out', [BillingController::class, 'checkout'])->middleware('perm:checkout.execute')->name('bookings.check-out');
    Route::post('/payments', [BillingController::class, 'recordPayment'])->middleware('perm:payments.receive')->name('payments.store');

    // Slice 6: Cancellations & Reversal Entries
    Route::get('/cancellations', [CancellationController::class, 'index'])->middleware('perm:bookings.view')->name('cancellations.index');
    Route::post('/bookings/{bookingId}/cancel', [CancellationController::class, 'cancelBooking'])->middleware('perm:bookings.cancel')->name('bookings.cancel');
    Route::post('/reversals', [CancellationController::class, 'approveReversal'])->middleware('perm:reversals.approve')->name('reversals.store');

    // Slice 1 & Operational Admin: Users, Roles, Audit Log, Notifications, Reports, Backup
    Route::get('/admin/users', [AdminController::class, 'usersIndex'])->middleware('perm:users.manage')->name('admin.users');
    Route::post('/admin/users', [AdminController::class, 'storeUser'])->middleware('perm:users.manage')->name('admin.users.store');
    Route::put('/admin/users/{userId}', [AdminController::class, 'updateUser'])->middleware('perm:users.manage')->name('admin.users.update');
    Route::put('/admin/roles/{roleId}/permissions', [AdminController::class, 'updateRolePermissions'])->middleware('perm:users.manage')->name('admin.roles.permissions');
    Route::get('/admin/audit-logs', [AdminController::class, 'auditLogs'])->middleware('perm:audit.view')->name('admin.audit-logs');
    Route::get('/notifications', [AdminController::class, 'notifications'])->middleware('perm:bookings.view')->name('notifications.index');
    Route::get('/reports', [AdminController::class, 'reports'])->middleware('perm:reports.view')->name('reports.index');
    Route::get('/admin/backups', [AdminController::class, 'backups'])->middleware('perm:backup.manage')->name('admin.backups');
    Route::post('/admin/backups', [AdminController::class, 'createBackup'])->middleware('perm:backup.manage')->name('admin.backups.create');
    Route::get('/admin/backups/{filename}', [AdminController::class, 'downloadBackup'])->middleware('perm:backup.manage')->name('admin.backups.download');
});
