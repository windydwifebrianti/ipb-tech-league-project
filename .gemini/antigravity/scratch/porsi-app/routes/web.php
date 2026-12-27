<?php

use App\Http\Controllers\AuthDemoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GroceryListController;
use App\Http\Controllers\MealPlanAgentController;
use App\Http\Controllers\MealPlanController;
use App\Http\Controllers\MealPlanDraftController;
use App\Http\Controllers\PantryController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthDemoController::class, 'landing'])->name('landing');
Route::post('/demo-login', [AuthDemoController::class, 'loginDemo'])->name('demo.login');
Route::post('/logout', [AuthDemoController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/pantry', [PantryController::class, 'index'])->name('pantry.index');
    Route::post('/pantry', [PantryController::class, 'store'])->name('pantry.store');
    Route::put('/pantry/{item}', [PantryController::class, 'update'])->name('pantry.update');
    Route::delete('/pantry/{item}', [PantryController::class, 'destroy'])->name('pantry.destroy');

    Route::get('/meal-plans', [MealPlanController::class, 'index'])->name('meal-plans.index');
    Route::get('/meal-plans/create', [MealPlanAgentController::class, 'create'])->name('meal-plans.create');
    Route::post('/meal-plans/agent-runs', [MealPlanAgentController::class, 'store'])->name('meal-plans.agent-runs.store');
    Route::get('/agent-runs/{run}', [MealPlanAgentController::class, 'show'])->name('agent-runs.show');

    Route::get('/meal-plan-drafts/{draft}', [MealPlanDraftController::class, 'show'])->name('meal-plan-drafts.show');
    Route::post('/meal-plan-drafts/{draft}/approve', [MealPlanDraftController::class, 'approve'])->name('meal-plan-drafts.approve');
    Route::post('/meal-plan-drafts/{draft}/revise', [MealPlanDraftController::class, 'revise'])->name('meal-plan-drafts.revise');
    Route::post('/meal-plan-drafts/{draft}/reject', [MealPlanDraftController::class, 'reject'])->name('meal-plan-drafts.reject');

    Route::get('/meal-plans/{plan}', [MealPlanController::class, 'show'])->name('meal-plans.show');
    Route::get('/meal-plans/{plan}/grocery-list', [GroceryListController::class, 'show'])->name('meal-plans.grocery-list');

    Route::get('/grocery-list', [GroceryListController::class, 'latest'])->name('grocery-list.latest');
    Route::post('/grocery-items/{item}/toggle', [GroceryListController::class, 'toggle'])->name('grocery-items.toggle');
});
