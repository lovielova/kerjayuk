<?php

use App\Http\Controllers\WebAdminController;
use App\Http\Controllers\WebApplicationController;
use App\Http\Controllers\WebApplicationInteractionController;
use App\Http\Controllers\WebAuthController;
use App\Http\Controllers\WebCompanyController;
use App\Http\Controllers\WebJobController;
use App\Http\Controllers\WebNotificationController;
use App\Http\Controllers\WebPelamarDashboardController;
use App\Http\Controllers\WebProfileController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebJobController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{id}', [WebJobController::class, 'show'])->name('jobs.show');
Route::get('/companies/{id}', [WebProfileController::class, 'showPublicCompany'])->name('companies.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login']);
    Route::get('/admin/login', [WebAuthController::class, 'showAdminLogin'])->name('admin.login');
    Route::post('/admin/login', [WebAuthController::class, 'adminLogin'])->name('admin.login.submit');
    Route::get('/register', [WebAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

    Route::get('/notifications', [WebNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [WebNotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
    Route::post('/notifications/{id}/read', [WebNotificationController::class, 'markAsRead'])->name('notifications.read');

    Route::get('/settings/profile', [WebProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/settings/account', [WebProfileController::class, 'updateAccount'])->name('profile.account.update');
    Route::put('/settings/pelamar-profile', [WebProfileController::class, 'updatePelamarProfile'])->name('profile.pelamar.update');
    Route::put('/settings/company-profile', [WebProfileController::class, 'updateCompanyProfile'])->name('profile.company.update');
    Route::put('/settings/password', [WebProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::delete('/settings/account', [WebProfileController::class, 'destroyAccount'])->name('profile.destroy');

    Route::post('/jobs/{id}/apply', [WebApplicationController::class, 'apply'])->name('jobs.apply');
    Route::post('/jobs/{id}/report', [WebJobController::class, 'report'])->name('jobs.report');
    Route::post('/jobs/{id}/bookmark', [WebPelamarDashboardController::class, 'toggleBookmark'])->name('jobs.bookmark');
    Route::get('/pelamar/dashboard', [WebPelamarDashboardController::class, 'dashboard'])->name('pelamar.dashboard');
    Route::get('/my-applications', [WebApplicationController::class, 'myApplications'])->name('applications.my');
    Route::get('/applications/{id}', [WebApplicationInteractionController::class, 'show'])->name('applications.show');
    Route::post('/applications/{id}/messages', [WebApplicationInteractionController::class, 'storeMessage'])->name('applications.messages.store');
    Route::post('/applications/{id}/followup-response', [WebApplicationInteractionController::class, 'respondFollowup'])->name('applications.followup.respond');
    Route::get('/applications/{id}/cv', [WebApplicationController::class, 'downloadCv'])->name('applications.cv');
    Route::get('/company-documents/{id}', [WebCompanyController::class, 'downloadDocument'])->name('company.documents.download');

    Route::prefix('company')->name('company.')->group(function () {
        Route::get('/dashboard', [WebCompanyController::class, 'dashboard'])->name('dashboard');
        Route::get('/profile/edit', [WebCompanyController::class, 'editProfile'])->name('profile.edit');
        Route::put('/profile', [WebCompanyController::class, 'updateProfile'])->name('profile.update');
        Route::post('/resubmit', [WebCompanyController::class, 'resubmitVerification'])->name('resubmit');

        Route::get('/jobs/create', [WebCompanyController::class, 'createJob'])->name('jobs.create');
        Route::post('/jobs', [WebCompanyController::class, 'storeJob'])->name('jobs.store');
        Route::get('/jobs/{id}/edit', [WebCompanyController::class, 'editJob'])->name('jobs.edit');
        Route::put('/jobs/{id}', [WebCompanyController::class, 'updateJob'])->name('jobs.update');
        Route::delete('/jobs/{id}', [WebCompanyController::class, 'destroyJob'])->name('jobs.destroy');
        Route::get('/jobs/{id}/applications', [WebCompanyController::class, 'jobApplications'])->name('jobs.applications');

        Route::patch('/applications/{id}/status', [WebCompanyController::class, 'updateApplicationStatus'])->name('applications.status');
        Route::put('/applications/{id}/followup', [WebApplicationInteractionController::class, 'saveFollowup'])->name('applications.followup');
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [WebAdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/verifications', [WebAdminController::class, 'verifications'])->name('verifications');
        Route::get('/companies', [WebAdminController::class, 'companies'])->name('companies.index');
        Route::get('/companies/export', [WebAdminController::class, 'exportCompaniesCsv'])->name('companies.export');
        Route::get('/companies/{id}', [WebAdminController::class, 'showCompany'])->name('companies.show');
        Route::post('/companies/{id}/verify', [WebAdminController::class, 'verifyCompany'])->name('companies.verify');
        Route::put('/companies/{id}/internal-notes', [WebAdminController::class, 'updateCompanyInternalNotes'])->name('companies.internalNotes');
        Route::get('/users', [WebAdminController::class, 'users'])->name('users.index');
        Route::get('/users/export', [WebAdminController::class, 'exportUsersCsv'])->name('users.export');
        Route::get('/users/{id}', [WebAdminController::class, 'showUser'])->name('users.show');
        Route::patch('/users/{id}/toggle-active', [WebAdminController::class, 'toggleUserActive'])->name('users.toggleActive');
        Route::get('/jobs', [WebAdminController::class, 'jobs'])->name('jobs.index');
        Route::patch('/jobs/{id}/moderate', [WebAdminController::class, 'moderateJob'])->name('jobs.moderate');
        Route::get('/reports', [WebAdminController::class, 'reports'])->name('reports.index');
        Route::post('/reports/{id}/resolve', [WebAdminController::class, 'resolveReport'])->name('reports.resolve');
        Route::get('/logs', [WebAdminController::class, 'logs'])->name('logs.index');
        Route::get('/settings', [WebAdminController::class, 'editSettings'])->name('settings.edit');
        Route::put('/settings/profile', [WebAdminController::class, 'updateSettingsProfile'])->name('settings.profile');
        Route::put('/settings/password', [WebAdminController::class, 'updateSettingsPassword'])->name('settings.password');
    });
});

Route::get('/health', function () {
    try {
        DB::select('select 1');

        return response()->json([
            'status' => 'ok',
            'database' => 'up',
        ], 200);
    } catch (\Throwable) {
        return response()->json([
            'status' => 'error',
            'database' => 'down',
        ], 503);
    }
});
