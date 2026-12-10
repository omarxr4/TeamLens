<?php

use App\Http\Controllers\DashboardController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::view('/', 'welcome')->name('home');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('team.dashboard');
    });

Route::middleware(['auth', 'verified'])->group(function () {
    Volt::route('projects', 'projects.⚡index')->name('projects.index');
    Volt::route('projects/{project}/tasks', 'tasks.⚡index')->name('projects.tasks.index');
});

require __DIR__.'/settings.php';
