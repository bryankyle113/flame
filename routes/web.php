<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\InAppNotificationController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\IssueReportController;
use App\Http\Controllers\MaintenanceRecordController;
use App\Http\Controllers\Officer\ActivityLogController;
use App\Http\Controllers\Officer\ReportController;
use App\Http\Controllers\Officer\UserController;
use App\Http\Controllers\PersonnelController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SupplyController;
use App\Http\Controllers\VehicleController;
use App\Models\Role;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'active.account'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [SearchController::class, 'index'])->name('search.index');
    Route::get('/notifications', [InAppNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [InAppNotificationController::class, 'markRead'])->name('notifications.read');

    // Officer-only management routes (registered before {id} show routes)
    Route::middleware('role:'.Role::OFFICER)->group(function () {
        Route::prefix('officer')->name('officer.')->group(function () {
            Route::resource('users', UserController::class)->except(['show', 'destroy']);
            Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');
            Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        });

        Route::get('/equipment/create', [EquipmentController::class, 'create'])->name('equipment.create');
        Route::post('/equipment', [EquipmentController::class, 'store'])->name('equipment.store');
        Route::get('/equipment/{equipment}/edit', [EquipmentController::class, 'edit'])->name('equipment.edit');
        Route::put('/equipment/{equipment}', [EquipmentController::class, 'update'])->name('equipment.update');
        Route::patch('/equipment/{equipment}/archive', [EquipmentController::class, 'toggleArchive'])->name('equipment.archive');

        Route::get('/personnel/create', [PersonnelController::class, 'create'])->name('personnel.create');
        Route::post('/personnel', [PersonnelController::class, 'store'])->name('personnel.store');
        Route::get('/personnel/{personnel}/edit', [PersonnelController::class, 'edit'])->name('personnel.edit');
        Route::put('/personnel/{personnel}', [PersonnelController::class, 'update'])->name('personnel.update');
        Route::patch('/personnel/{personnel}/active', [PersonnelController::class, 'toggleActive'])->name('personnel.active');
        Route::post('/personnel/{personnel}/assignments', [PersonnelController::class, 'storeAssignment'])->name('personnel.assignments.store');

        Route::get('/vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
        Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
        Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
        Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
        Route::patch('/vehicles/{vehicle}/archive', [VehicleController::class, 'toggleArchive'])->name('vehicles.archive');

        Route::get('/supplies/create', [SupplyController::class, 'create'])->name('supplies.create');
        Route::post('/supplies', [SupplyController::class, 'store'])->name('supplies.store');
        Route::get('/supplies/{supply}/edit', [SupplyController::class, 'edit'])->name('supplies.edit');
        Route::put('/supplies/{supply}', [SupplyController::class, 'update'])->name('supplies.update');
        Route::patch('/supplies/{supply}/archive', [SupplyController::class, 'toggleArchive'])->name('supplies.archive');
        Route::patch('/issue-reports/{issueReport}/review', [IssueReportController::class, 'review'])->name('issue-reports.review');

        Route::get('/inspections/create', [InspectionController::class, 'create'])->name('inspections.create');
        Route::post('/inspections', [InspectionController::class, 'store'])->name('inspections.store');
        Route::get('/maintenance/create', [MaintenanceRecordController::class, 'create'])->name('maintenance.create');
        Route::post('/maintenance', [MaintenanceRecordController::class, 'store'])->name('maintenance.store');
        Route::patch('/maintenance/{maintenance}/status', [MaintenanceRecordController::class, 'updateStatus'])->name('maintenance.updateStatus');
    });

    // Permitted read & submission views (Officer & Personnel)
    Route::get('/issue-reports', [IssueReportController::class, 'index'])->name('issue-reports.index');
    Route::get('/issue-reports/create', [IssueReportController::class, 'create'])->name('issue-reports.create');
    Route::post('/issue-reports', [IssueReportController::class, 'store'])->name('issue-reports.store');
    Route::get('/issue-reports/{issueReport}', [IssueReportController::class, 'show'])->name('issue-reports.show');
    Route::get('/issue-reports/{issueReport}/photo', [IssueReportController::class, 'photo'])->name('issue-reports.photo');

    // Permitted read views (Officer & Personnel)
    Route::get('/equipment', [EquipmentController::class, 'index'])->name('equipment.index');
    Route::get('/equipment/{equipment}', [EquipmentController::class, 'show'])->name('equipment.show');

    Route::get('/personnel', [PersonnelController::class, 'index'])->name('personnel.index');
    Route::get('/personnel/{personnel}', [PersonnelController::class, 'show'])->name('personnel.show');

    Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
    Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');

    Route::get('/supplies', [SupplyController::class, 'index'])->name('supplies.index');
    Route::get('/supplies/transactions', [SupplyController::class, 'transactions'])->name('supplies.transactions');
    Route::get('/supplies/{supply}', [SupplyController::class, 'show'])->name('supplies.show');
    Route::post('/supplies/{supply}/transactions', [SupplyController::class, 'recordTransaction'])->name('supplies.transactions.store');

    Route::get('/inspections', [InspectionController::class, 'index'])->name('inspections.index');
    Route::get('/inspections/{inspection}', [InspectionController::class, 'show'])->name('inspections.show');
    Route::patch('/inspections/{inspection}/record', [InspectionController::class, 'record'])->name('inspections.record');

    Route::get('/maintenance', [MaintenanceRecordController::class, 'index'])->name('maintenance.index');
    Route::get('/maintenance/{maintenance}', [MaintenanceRecordController::class, 'show'])->name('maintenance.show');
});
