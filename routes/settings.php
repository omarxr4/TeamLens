<?php

use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;


Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'pages::settings.profile')->name('profile.edit');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Volt::route('settings/appearance', 'pages::settings.appearance')->name('appearance.edit');

    Volt::route('settings/security', 'pages::settings.security')
        ->name('security.edit');

    Volt::route('settings/teams', 'teams.⚡index')->name('teams.index');

    Route::middleware(EnsureTeamMembership::class)->group(function () {
        Volt::route('settings/teams/{team}', 'teams.⚡edit')->name('teams.edit');
    });
});
