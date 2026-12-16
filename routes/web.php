<?php

use App\Http\Controllers\Diet\DownloadDietPlanPdfController;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Dashboard;
use App\Livewire\Household\AcceptInvitation;
use App\Livewire\Household\ManageHousehold;
use App\Livewire\Plan\ChoosePlanWindow;
use App\Livewire\Profile\ManageProfile;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::livewire('/', Dashboard::class)->name('dashboard');
    Route::livewire('/household', ManageHousehold::class)->name('household');
    Route::livewire('/profile', ManageProfile::class)->name('profile');
    Route::redirect('/snapshots', '/profile')->name('snapshots');
    Route::redirect('/preferences', '/household')->name('preferences');
    Route::livewire('/plan', ChoosePlanWindow::class)->name('plan-window');
    Route::get('/plan/{dietPlan}/pdf', DownloadDietPlanPdfController::class)
        ->whereNumber('dietPlan')
        ->name('diet-plan.download');
});

Route::livewire('/invitations/{token}', AcceptInvitation::class)->name('household.invitations.accept');

Route::middleware('guest')->group(function () {
    Route::livewire('/login', Login::class)->name('login');
    Route::livewire('/register', Register::class)->name('register');
    Route::livewire('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::livewire('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});
