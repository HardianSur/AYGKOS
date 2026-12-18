<?php

use App\Http\Controllers\Admin\ComplaintController as AdminComplaintController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\KostController as AdminKostController;
use App\Http\Controllers\Admin\KostDeletionController;
use App\Http\Controllers\Admin\KostReviewController;
use App\Http\Controllers\Admin\RuleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\WhatsappVerificationController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\Customer\FavoriteController;
use App\Http\Controllers\Customer\ProfileController as CustomerProfileController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\KostController;
use App\Http\Controllers\Owner\RoomTypeController;
use App\Http\Controllers\Search\KostSearchController;
use App\Http\Controllers\Search\RoomTypeDetailController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');

Route::get('kosts', [KostSearchController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('kosts.index');

Route::get('kosts/{kost}/tipe/{roomType}', RoomTypeDetailController::class)
    ->scopeBindings()
    ->name('kosts.rooms.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function (Request $request) {
        return match ($request->user()?->role?->name) {
            'customer' => to_route('home'),
            'pemilik_kost' => to_route('owner.dashboard'),
            'admin', 'super_admin' => to_route('admin.dashboard'),
            default => abort(403),
        };
    })->name('dashboard');

    Route::get('notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::get('notifications/unread', [NotificationController::class, 'unread'])
        ->name('notifications.unread');
    Route::post('notifications/read', [NotificationController::class, 'read'])
        ->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])
        ->name('notifications.readAll');
});

Route::middleware(['auth', 'verified', 'role:customer'])
    ->group(function () {
        Route::get('favorites', [FavoriteController::class, 'index'])->name('favorites.index');
        Route::post('favorites/{roomType}', [FavoriteController::class, 'store'])->name('favorites.store');
        Route::delete('favorites', [FavoriteController::class, 'destroyAll'])->name('favorites.destroyAll');
        Route::delete('favorites/{favorite}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');
    });

// Profil tetap terbuka untuk Customer yang belum terverifikasi agar email
// yang salah ketik masih bisa diperbaiki. Aksi sensitif tetap butuh verifikasi.
Route::middleware(['auth', 'role:customer'])
    ->prefix('profile')
    ->name('customer.profile.')
    ->group(function () {
        Route::get('/', [CustomerProfileController::class, 'edit'])->name('edit');
        Route::patch('/', [CustomerProfileController::class, 'update'])->name('update');
    });

Route::middleware(['auth', 'verified', 'role:customer'])
    ->prefix('profile')
    ->name('customer.profile.')
    ->group(function () {
        Route::put('password', [CustomerProfileController::class, 'updatePassword'])
            ->middleware('throttle:6,1')
            ->name('password.update');
        Route::delete('/', [CustomerProfileController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'verified', 'role:customer,pemilik_kost'])
    ->group(function () {
        Route::get('complaints', [ComplaintController::class, 'index'])->name('complaints.index');
        Route::get('complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
        Route::post('complaints', [ComplaintController::class, 'store'])->name('complaints.store');
        // Harus di atas `complaints/{complaint}` agar tidak tertangkap sebagai ID.
        Route::get('complaints/kosts', [ComplaintController::class, 'kosts'])->name('complaints.kosts');
        Route::get('complaints/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
    });

Route::middleware(['auth', 'verified', 'role:admin,super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        Route::get('complaints', [AdminComplaintController::class, 'index'])->name('complaints.index');
        Route::get('complaints/{complaint}', [AdminComplaintController::class, 'show'])->name('complaints.show');
        Route::post('complaints/{complaint}/respond', [AdminComplaintController::class, 'respond'])->name('complaints.respond');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::put('users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status');

        Route::get('kosts', [AdminKostController::class, 'index'])->name('kosts.index');
        Route::get('kosts/{kost}', [AdminKostController::class, 'show'])->name('kosts.show');
        Route::post('kosts/{kost}/approve', [KostReviewController::class, 'approve'])->name('kosts.approve');
        Route::post('kosts/{kost}/reject', [KostReviewController::class, 'reject'])->name('kosts.reject');
        Route::post('kosts/{kost}/suspend', [KostReviewController::class, 'suspend'])->name('kosts.suspend');
        Route::post('kosts/{kost}/deletion/approve', [KostDeletionController::class, 'approve'])->name('kosts.deletion.approve');
        Route::post('kosts/{kost}/deletion/reject', [KostDeletionController::class, 'reject'])->name('kosts.deletion.reject');

        Route::get('facilities', [FacilityController::class, 'index'])->name('facilities.index');
        Route::post('facilities', [FacilityController::class, 'store'])->name('facilities.store');
        Route::put('facilities/{facility}', [FacilityController::class, 'update'])->name('facilities.update');
        Route::delete('facilities/{facility}', [FacilityController::class, 'destroy'])->name('facilities.destroy');

        Route::get('rules', [RuleController::class, 'index'])->name('rules.index');
        Route::post('rules', [RuleController::class, 'store'])->name('rules.store');
        Route::put('rules/{rule}', [RuleController::class, 'update'])->name('rules.update');
        Route::delete('rules/{rule}', [RuleController::class, 'destroy'])->name('rules.destroy');
    });

Route::middleware(['auth', 'verified', 'role:pemilik_kost'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {
        Route::get('dashboard', OwnerDashboardController::class)->name('dashboard');

        Route::get('kosts', [KostController::class, 'index'])->name('kosts.index');
        Route::get('kosts/create', [KostController::class, 'create'])->name('kosts.create');
        Route::post('kosts', [KostController::class, 'store'])->name('kosts.store');
        Route::get('kosts/{kost}/edit', [KostController::class, 'edit'])->name('kosts.edit');
        Route::put('kosts/{kost}', [KostController::class, 'update'])->name('kosts.update');
        Route::delete('kosts/{kost}', [KostController::class, 'destroy'])->name('kosts.destroy');
        Route::patch('kosts/{kost}/status', [KostController::class, 'changeStatus'])->name('kosts.status');
        Route::post('kosts/{kost}/resubmit', [KostController::class, 'resubmit'])->name('kosts.resubmit');
        Route::post('kosts/{kost}/deletion-request', [KostController::class, 'requestDeletion'])->name('kosts.deletion.request');
        Route::delete('kosts/{kost}/deletion-request', [KostController::class, 'cancelDeletion'])->name('kosts.deletion.cancel');

        Route::get('kosts/{kost}/types', [RoomTypeController::class, 'index'])->name('kosts.types.index');
        Route::get('kosts/{kost}/types/create', [RoomTypeController::class, 'create'])->name('kosts.types.create');
        Route::post('kosts/{kost}/types', [RoomTypeController::class, 'store'])->name('kosts.types.store');
        Route::get('kosts/{kost}/types/{roomType}/edit', [RoomTypeController::class, 'edit'])->name('kosts.types.edit');
        Route::put('kosts/{kost}/types/{roomType}', [RoomTypeController::class, 'update'])->name('kosts.types.update');
        Route::patch('kosts/{kost}/types/{roomType}/status', [RoomTypeController::class, 'changeStatus'])->name('kosts.types.status');
        Route::patch('kosts/{kost}/room-types/{roomType}/available-rooms', [RoomTypeController::class, 'updateAvailableRooms'])->name('room-types.available-rooms.update');
        Route::delete('kosts/{kost}/types/{roomType}', [RoomTypeController::class, 'destroy'])->name('kosts.types.destroy');
    });

Route::middleware(['auth'])->group(function () {
    Route::get('verify-whatsapp', [WhatsappVerificationController::class, 'show'])
        ->name('verification.whatsapp.notice');

    Route::post('verify-whatsapp', [WhatsappVerificationController::class, 'store'])
        ->name('verification.whatsapp.store');

    Route::post('verify-whatsapp/resend', [WhatsappVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.whatsapp.send');
});

require __DIR__.'/settings.php';
