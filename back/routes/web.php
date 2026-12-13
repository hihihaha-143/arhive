<?php

use App\Http\Controllers\Admin\ArchiveRequestController;
use App\Http\Controllers\Admin\BoxController;
use App\Http\Controllers\Admin\CaseController;
use App\Http\Controllers\Admin\CaseExportController;
use App\Http\Controllers\Admin\CaseImportController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoanController;
use App\Http\Controllers\Admin\DirectoryController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SettingsPageController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\DestructionActController;
use App\Http\Controllers\Admin\DestructionController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RackController;
use App\Http\Controllers\Admin\ShelfController;
use App\Http\Controllers\Admin\StorageController;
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

Route::get('/r/{token}/blank', [PublicRequestController::class, 'blank'])
    ->name('requests.blank');

Route::get('/blank', [PublicRequestController::class, 'blankTemplate'])
    ->name('blank.template');

/*
| Админка: только администратор архива.
*/
Route::middleware(['auth', 'can:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        // Заявки (п.6): список, карточка, статус, скан, привязка к делу, бланк.
        Route::get('/requests', [ArchiveRequestController::class, 'index'])->name('requests');
        Route::get('/requests/{archiveRequest}', [ArchiveRequestController::class, 'show'])->name('requests.show');
        Route::patch('/requests/{archiveRequest}/status', [ArchiveRequestController::class, 'updateStatus'])->name('requests.status');
        Route::post('/requests/{archiveRequest}/scan', [ArchiveRequestController::class, 'uploadScan'])->name('requests.scan.upload');
        Route::get('/requests/{archiveRequest}/scan', [ArchiveRequestController::class, 'downloadScan'])->name('requests.scan.download');
        Route::post('/requests/{archiveRequest}/case', [ArchiveRequestController::class, 'attachCase'])->name('requests.attach');
        Route::get('/requests/{archiveRequest}/blank', [ArchiveRequestController::class, 'blank'])->name('requests.blank');

        // Хранение: схема, стеллажи, полки, коробки (п.3).
        Route::get('/storage', [StorageController::class, 'index'])->name('storage');

        Route::get('/racks', [RackController::class, 'index'])->name('racks.index');
        Route::put('/racks/{rack}', [RackController::class, 'update'])->name('racks.update');

        Route::post('/racks/{rack}/shelves', [ShelfController::class, 'store'])->name('shelves.store');
        Route::put('/shelves/{shelf}', [ShelfController::class, 'update'])->name('shelves.update');
        Route::delete('/shelves/{shelf}', [ShelfController::class, 'destroy'])->name('shelves.destroy');

        Route::post('/boxes', [BoxController::class, 'store'])->name('boxes.store');
        Route::get('/boxes/{box}', [BoxController::class, 'show'])->name('boxes.show');
        Route::put('/boxes/{box}', [BoxController::class, 'update'])->name('boxes.update');
        Route::delete('/boxes/{box}', [BoxController::class, 'destroy'])->name('boxes.destroy');
        Route::post('/boxes/{box}/floor', [BoxController::class, 'toFloor'])->name('boxes.floor');
        Route::post('/boxes/{box}/shelf', [BoxController::class, 'toShelf'])->name('boxes.shelf');

        // Дела и тома (п.4).
        Route::get('/cases', [CaseController::class, 'index'])->name('cases.index');
        Route::get('/cases/create', [CaseController::class, 'create'])->name('cases.create');
        Route::post('/cases', [CaseController::class, 'store'])->name('cases.store');
        Route::post('/cases/bulk', [CaseController::class, 'bulk'])->name('cases.bulk');
        Route::post('/cases/export', CaseExportController::class)->name('cases.export');
        Route::post('/cases/{id}/restore', [CaseController::class, 'restore'])->name('cases.restore');
        Route::get('/cases/search', [ArchiveRequestController::class, 'searchCases'])->name('cases.search');
        Route::get('/cases/import', [CaseImportController::class, 'show'])->name('cases.import');
        Route::post('/cases/import', [CaseImportController::class, 'store'])->name('cases.import.store');
        Route::get('/cases/import/template', [CaseImportController::class, 'template'])->name('cases.import.template');
        Route::get('/cases/{case}', [CaseController::class, 'show'])->name('cases.show');
        Route::get('/cases/{case}/edit', [CaseController::class, 'edit'])->name('cases.edit');
        Route::put('/cases/{case}', [CaseController::class, 'update'])->name('cases.update');
        Route::delete('/cases/{case}', [CaseController::class, 'destroy'])->name('cases.destroy');

        // Уничтожение (п.7).
        Route::get('/destruction', [DestructionController::class, 'index'])->name('destruction');
        Route::get('/destruction/export', [DestructionController::class, 'export'])->name('destruction.export');
        Route::get('/destruction/acts', [DestructionActController::class, 'index'])->name('acts.index');
        Route::post('/destruction/acts', [DestructionActController::class, 'store'])->name('acts.store');
        Route::get('/destruction/acts/{act}', [DestructionActController::class, 'show'])->name('acts.show');
        Route::get('/destruction/acts/{act}/download', [DestructionActController::class, 'download'])->name('acts.download');
        // Отчёты и описи (п.8).
        // Выдача и возврат (O).
        Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
        Route::post('/loans/issue', [LoanController::class, 'issue'])->name('loans.issue');
        Route::post('/loans/{loan}/return', [LoanController::class, 'returnLoan'])->name('loans.return');
        Route::get('/loans/export', [LoanController::class, 'export'])->name('loans.export');

        // Настройки (K): пользователи, справочники, параметры.
        Route::get('/settings', SettingsPageController::class)->name('settings');
        Route::post('/settings/users', [UserController::class, 'store'])->name('settings.users.store');
        Route::put('/settings/users/{user}', [UserController::class, 'update'])->name('settings.users.update');
        Route::post('/settings/users/{user}/password', [UserController::class, 'resetPassword'])->name('settings.users.password');
        Route::post('/settings/departments', [DirectoryController::class, 'departments'])->name('settings.departments.store');
        Route::put('/settings/departments/{department}', [DirectoryController::class, 'updateDepartment'])->name('settings.departments.update');
        Route::post('/settings/employees', [DirectoryController::class, 'employees'])->name('settings.employees.store');
        Route::put('/settings/employees/{employee}', [DirectoryController::class, 'updateEmployee'])->name('settings.employees.update');
        Route::delete('/settings/employees/{employee}', [DirectoryController::class, 'destroyEmployee'])->name('settings.employees.destroy');
        Route::post('/settings/periods', [DirectoryController::class, 'periods'])->name('settings.periods.store');
        Route::delete('/settings/periods/{period}', [DirectoryController::class, 'destroyPeriod'])->name('settings.periods.destroy');
        Route::put('/settings/params', [SettingController::class, 'update'])->name('settings.params.update');
        Route::post('/settings/logo', [SettingController::class, 'uploadLogo'])->name('settings.logo.upload');
        Route::get('/settings/logo', [SettingController::class, 'logo'])->name('settings.logo');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');
        Route::get('/reports/box', [ReportController::class, 'box'])->name('reports.box');
        Route::get('/reports/destruction', [ReportController::class, 'destruction'])->name('reports.destruction');
        Route::get('/reports/expiring', [ReportController::class, 'expiring'])->name('reports.expiring');
        Route::get('/reports/requests', [ReportController::class, 'requests'])->name('reports.requests');

        // Очередь больших выгрузок (I7).
        Route::post('/exports', [ExportController::class, 'store'])->name('exports.store');
        Route::get('/exports/{export}/download', [ExportController::class, 'download'])->name('exports.download');
    });
