<?php

use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\PublicRequestController;
use Illuminate\Support\Facades\Route;

/*
| Публичная зона: авторизации нет.
| Вход администратора и кнопка «Оставить заявку» живут на одной странице.
*/
Route::get('/', [PublicRequestController::class, 'home'])->name('home');

Route::post('/requests', [PublicRequestController::class, 'store'])
    ->middleware('throttle:10,60')
    ->name('requests.store');

Route::get('/r/{token}', [PublicRequestController::class, 'status'])
    ->name('requests.status');

/*
| Админка: только администратор архива.
*/
Route::middleware(['auth', 'can:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [PageController::class, 'dashboard'])->name('dashboard');
        Route::get('/requests', [PageController::class, 'requests'])->name('requests');
        Route::get('/cases', [PageController::class, 'cases'])->name('cases');
        Route::get('/storage', [PageController::class, 'storage'])->name('storage');
        Route::get('/destruction', [PageController::class, 'destruction'])->name('destruction');
        Route::get('/reports', [PageController::class, 'reports'])->name('reports');
    });
