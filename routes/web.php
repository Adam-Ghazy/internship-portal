<?php

use App\Http\Controllers\Admin\StaffUserController;
use App\Http\Controllers\ApplicantDashboardController;
use App\Http\Controllers\ApplyController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\InternshipRequestController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffVacancyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/posisi', [PublicPortalController::class, 'vacancies'])->name('vacancies.index');
Route::get('/alur-seleksi', [PublicPortalController::class, 'selectionFlow'])->name('selection-flow');
Route::get('/posisi/{slug}', [PublicPortalController::class, 'showVacancy'])->name('vacancies.show');

Route::middleware('auth:web')->group(function (): void {
    Route::get('/profil', [ApplicantDashboardController::class, 'editProfile'])->name('applicant.profile.edit');
    Route::put('/profil', [ApplicantDashboardController::class, 'updateProfile'])
        ->middleware('throttle:portal-writes')->name('applicant.profile.update');
    Route::get('/posisi/{slug}/lamar', [ApplyController::class, 'create'])->name('apply.create');
    Route::get('/lamaran', [ApplyController::class, 'index'])->name('applications.index');
    Route::get('/lamaran/{application}', [ApplyController::class, 'show'])->whereNumber('application')->name('applications.show');
    Route::get('/lamaran/{application}/tarik', [ApplyController::class, 'confirmWithdrawal'])->whereNumber('application')->name('applications.withdraw.confirm');
    Route::post('/lamaran/{application}/tarik', [ApplyController::class, 'withdraw'])
        ->middleware('throttle:portal-writes')->whereNumber('application')->name('applications.withdraw');
    Route::post('/lamaran/{application}/profil', [ApplyController::class, 'saveProfile'])
        ->middleware('throttle:portal-writes')->whereNumber('application')->name('apply.profile');
    Route::post('/lamaran/{application}/dokumen', [ApplyController::class, 'uploadDocument'])
        ->middleware('throttle:portal-uploads')->whereNumber('application')->name('apply.documents');
    Route::post('/lamaran/{application}/submit', [ApplyController::class, 'submit'])
        ->middleware('throttle:portal-writes')->whereNumber('application')->name('apply.submit');
});

Route::prefix('staf')->name('staff.')->middleware(['auth:web', 'staff.role:admin,manager,sm'])->group(function (): void {
    Route::get('/', [StaffController::class, 'dashboard'])->name('dashboard');
    Route::get('/lamaran', [StaffController::class, 'index'])->name('index');
    Route::get('/lamaran/{application}', [StaffController::class, 'show'])->whereNumber('application')->name('show');
    Route::get('/lamaran/{application}/dokumen/{document}', [StaffController::class, 'download'])
        ->whereNumber('application')->whereNumber('document')->name('documents');
    Route::post('/lamaran/{application}/assign', [StaffController::class, 'assign'])
        ->middleware(['staff.role:admin', 'throttle:portal-writes'])->whereNumber('application')->name('assign');
    Route::post('/lamaran/{application}/revisi', [StaffController::class, 'requestRevision'])
        ->middleware(['staff.role:admin', 'throttle:portal-writes'])->whereNumber('application')->name('revision');
    Route::post('/lamaran/{application}/review', [StaffController::class, 'review'])
        ->middleware(['staff.role:manager,sm', 'throttle:portal-writes'])->whereNumber('application')->name('review');
    Route::post('/lamaran/{application}/catatan', [StaffController::class, 'addNote'])
        ->middleware('throttle:portal-writes')->whereNumber('application')->name('notes.store');
    Route::post('/lamaran/{application}/putuskan', [StaffController::class, 'publish'])
        ->middleware(['staff.role:admin', 'throttle:portal-writes'])->whereNumber('application')->name('publish');
});

Route::prefix('staf/permintaan')->name('staff.requests.')->middleware(['auth:web', 'staff.role:admin,manager'])->group(function (): void {
    Route::get('/', [InternshipRequestController::class, 'index'])->name('index');
    Route::get('/create', [InternshipRequestController::class, 'create'])
        ->middleware('staff.role:manager')->name('create');
    Route::post('/', [InternshipRequestController::class, 'store'])
        ->middleware(['staff.role:manager', 'throttle:portal-writes'])->name('store');
    Route::get('/{internshipRequest}', [InternshipRequestController::class, 'show'])
        ->whereNumber('internshipRequest')->name('show');
    Route::post('/{internshipRequest}/proses', [InternshipRequestController::class, 'process'])
        ->middleware(['staff.role:admin', 'throttle:portal-writes'])->whereNumber('internshipRequest')->name('process');
    Route::post('/{internshipRequest}/terbitkan', [InternshipRequestController::class, 'publish'])
        ->middleware(['staff.role:admin', 'throttle:portal-writes'])->whereNumber('internshipRequest')->name('publish');
    Route::post('/{internshipRequest}/batalkan', [InternshipRequestController::class, 'cancel'])
        ->middleware('throttle:portal-writes')->whereNumber('internshipRequest')->name('cancel');
    Route::post('/{internshipRequest}/buka-kembali', [InternshipRequestController::class, 'reopen'])
        ->middleware(['staff.role:admin', 'throttle:portal-writes'])->whereNumber('internshipRequest')->name('reopen');
});

Route::prefix('staf/lowongan')->name('staff.vacancies.')->middleware(['auth:web', 'staff.role:admin,manager,sm'])->group(function (): void {
    Route::get('/', [StaffVacancyController::class, 'index'])->name('index');
    Route::get('/{vacancy}/edit', [StaffVacancyController::class, 'edit'])
        ->middleware('staff.role:admin')->whereNumber('vacancy')->name('edit');
    Route::patch('/{vacancy}', [StaffVacancyController::class, 'update'])
        ->middleware(['staff.role:admin', 'throttle:portal-writes'])->whereNumber('vacancy')->name('update');
    Route::post('/{vacancy}/tayangkan', [StaffVacancyController::class, 'publish'])
        ->middleware(['staff.role:admin', 'throttle:portal-writes'])->whereNumber('vacancy')->name('publish');
    Route::post('/{vacancy}/tutup', [StaffVacancyController::class, 'close'])
        ->middleware(['staff.role:admin', 'throttle:portal-writes'])->whereNumber('vacancy')->name('close');
});

Route::prefix('staf/pengguna')->name('staff.users.')->middleware(['auth:web', 'staff.role:admin'])->group(function (): void {
    Route::get('/', [StaffUserController::class, 'index'])->name('index');
    Route::get('/create', [StaffUserController::class, 'create'])->name('create');
    Route::post('/', [StaffUserController::class, 'store'])
        ->middleware('throttle:portal-writes')->name('store');
    Route::get('/{user}/edit', [StaffUserController::class, 'edit'])->whereNumber('user')->name('edit');
    Route::patch('/{user}', [StaffUserController::class, 'update'])
        ->middleware('throttle:portal-writes')->whereNumber('user')->name('update');
    Route::post('/{user}/status', [StaffUserController::class, 'toggle'])
        ->middleware('throttle:portal-writes')->whereNumber('user')->name('toggle');
});

Route::middleware('guest:web')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:register');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth:web')->name('logout');

Route::get('/dashboard', [ApplicantDashboardController::class, 'index'])
    ->middleware('auth:web')
    ->name('dashboard');
