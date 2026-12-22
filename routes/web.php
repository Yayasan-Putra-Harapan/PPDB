<?php

use App\Http\Controllers\Admin\RegistrationController as AdminRegistrationController;
use App\Http\Controllers\Auth\ParentAuthController;
use App\Http\Controllers\Parent\DashboardController as ParentDashboardController;
use App\Http\Controllers\Parent\RegistrationWizardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $user = $request->user();

    if ($user) {
        return redirect()->route($user->isAdmin() ? 'admin.registrations.index' : 'parent.dashboard');
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [ParentAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [ParentAuthController::class, 'login'])->name('login.store');

    Route::get('/register', [ParentAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [ParentAuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [ParentAuthController::class, 'logout'])->name('logout');
    Route::get('/pendaftaran/{registration}/sertifikat', [AdminRegistrationController::class, 'downloadCertificate'])
        ->name('registrations.certificate');
});

Route::middleware(['auth', 'role:parent'])->group(function (): void {
    Route::get('/dashboard', [ParentDashboardController::class, 'index'])->name('parent.dashboard');
    Route::post('/pendaftaran/{registration}/buka-hasil', [ParentDashboardController::class, 'markResultOpened'])
        ->name('parent.registrations.open-result');
    Route::get('/pendaftaran', [RegistrationWizardController::class, 'create'])->name('parent.registrations.create');
    Route::post('/pendaftaran/verifikasi-alumni', [RegistrationWizardController::class, 'verifyAlumni'])
        ->name('parent.registrations.verify-alumni');
    Route::post('/pendaftaran/siswa-baru', [RegistrationWizardController::class, 'storeSiswaBaru'])
        ->name('parent.registrations.store-siswa-baru');
    Route::post('/pendaftaran/alumni', [RegistrationWizardController::class, 'storeAlumni'])
        ->name('parent.registrations.store-alumni');
    Route::get('/pendaftaran/{registration}/sukses', [RegistrationWizardController::class, 'success'])
        ->name('parent.registrations.success');
});

Route::middleware(['auth', 'role:admin_ppdb'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/pendaftar', [AdminRegistrationController::class, 'index'])->name('registrations.index');
        Route::get('/pendaftar/{registration}', [AdminRegistrationController::class, 'show'])->name('registrations.show');
        Route::post('/pendaftar/{registration}/jadwal-wawancara', [AdminRegistrationController::class, 'storeInterviewSchedule'])
            ->name('registrations.schedule');
        Route::post('/pendaftar/{registration}/terima', [AdminRegistrationController::class, 'accept'])
            ->name('registrations.accept');
        Route::post('/pendaftar/{registration}/tolak', [AdminRegistrationController::class, 'reject'])
            ->name('registrations.reject');
    });
