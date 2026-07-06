<?php
// Tambahkan ke routes/web.php yang sudah ada

use App\Http\Controllers\DashboardController;

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/dashboard/run-optimization', [DashboardController::class, 'runOptimization'])->name('dashboard.run-optimization');
Route::get('/dashboard/schedule.json', [DashboardController::class, 'scheduleJson'])->name('dashboard.schedule-json');
