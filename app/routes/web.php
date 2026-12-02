<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EcrExportController;
use App\Http\Controllers\EmployeeImportController;
use App\Http\Controllers\MasterRecordController;
use App\Http\Controllers\MonthlyInputController;
use App\Http\Controllers\PfApprovalController;
use App\Http\Controllers\PfReviewController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/desktop-health', function () {
    DB::select('select 1');

    return response()->json(['application' => 'PFConnect']);
})->name('desktop.health');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->middleware('throttle:5,1');
    Route::get('/setup', [AuthController::class, 'setup'])->name('setup');
    Route::post('/setup', [AuthController::class, 'initialize'])->middleware('throttle:5,1');
});
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [WorkspaceController::class, 'index'])->name('dashboard');
    Route::get('/companies/create', [WorkspaceController::class, 'companyForm'])->name('companies.create');
    Route::post('/companies', [WorkspaceController::class, 'saveCompany'])->name('companies.store');
    Route::get('/companies/{company}/edit', [WorkspaceController::class, 'companyForm'])->name('companies.edit');
    Route::put('/companies/{company}', [WorkspaceController::class, 'saveCompany'])->name('companies.update');
    Route::get('/companies/{company}/masters/{type}', [MasterRecordController::class, 'index'])->name('master-records.index');
    Route::post('/companies/{company}/masters/{type}', [MasterRecordController::class, 'save'])->name('master-records.store');
    Route::get('/companies/{company}/masters/{type}/{record}/edit', [MasterRecordController::class, 'edit'])->name('master-records.edit');
    Route::put('/companies/{company}/masters/{type}/{record}', [MasterRecordController::class, 'save'])->name('master-records.update');
    Route::get('/companies/{company}/reports/employees', [ReportController::class, 'employees'])->name('reports.employees');
    Route::get('/companies/{company}/employee-import', [EmployeeImportController::class, 'index'])->name('employee-import.index');
    Route::get('/companies/{company}/employee-import/template', [EmployeeImportController::class, 'template'])->name('employee-import.template');
    Route::post('/companies/{company}/employee-import/preview', [EmployeeImportController::class, 'preview'])->name('employee-import.preview');
    Route::post('/companies/{company}/employee-import', [EmployeeImportController::class, 'store'])->name('employee-import.store');
    Route::get('/companies/{company}/ecr', [EcrExportController::class, 'index'])->name('ecr-exports.index');
    Route::scopeBindings()->group(function () {
        Route::get('/companies/{company}/pf-approvals/{approval}/ecr', [EcrExportController::class, 'preview'])->name('ecr-exports.preview');
        Route::post('/companies/{company}/pf-approvals/{approval}/ecr', [EcrExportController::class, 'generate'])->name('ecr-exports.generate');
        Route::get('/companies/{company}/pf-approvals/{approval}/ecr/{export}', [EcrExportController::class, 'show'])->name('ecr-exports.show');
        Route::post('/companies/{company}/pf-approvals/{approval}/ecr/{export}/download', [EcrExportController::class, 'download'])->name('ecr-exports.download');
        Route::get('/companies/{company}/pf-approvals', [PfApprovalController::class, 'index'])->name('pf-approvals.index');
        Route::post('/companies/{company}/pf-approvals/approve', [PfApprovalController::class, 'approve'])->name('pf-approvals.approve');
        Route::post('/companies/{company}/pf-approvals/reopen', [PfApprovalController::class, 'reopen'])->name('pf-approvals.reopen');
        Route::get('/companies/{company}/pf-approvals/{approval}', [PfApprovalController::class, 'show'])->name('pf-approvals.show');
        Route::get('/companies/{company}/pf-review', [PfReviewController::class, 'index'])->name('pf-review.index');
        Route::get('/companies/{company}/pf-review/{employee}', [PfReviewController::class, 'edit'])->name('pf-review.edit');
        Route::post('/companies/{company}/pf-review/{employee}', [PfReviewController::class, 'store'])->name('pf-review.store');
        Route::get('/companies/{company}/transactions', [MonthlyInputController::class, 'index'])->name('monthly-inputs.index');
        Route::get('/companies/{company}/transactions/{employee}/edit', [MonthlyInputController::class, 'edit'])->name('monthly-inputs.edit');
        Route::put('/companies/{company}/transactions/{employee}', [MonthlyInputController::class, 'update'])->name('monthly-inputs.update');
        Route::get('/companies/{company}/employees', [WorkspaceController::class, 'employees'])->name('employees.index');
        Route::get('/companies/{company}/employees/create', [WorkspaceController::class, 'employeeForm'])->name('employees.create');
        Route::post('/companies/{company}/employees', [WorkspaceController::class, 'saveEmployee'])->name('employees.store');
        Route::get('/companies/{company}/employees/{employee}/photos/{kind}', [WorkspaceController::class, 'employeePhoto'])->name('employees.photo');
        Route::get('/companies/{company}/employees/{employee}/edit', [WorkspaceController::class, 'employeeForm'])->name('employees.edit');
        Route::put('/companies/{company}/employees/{employee}', [WorkspaceController::class, 'saveEmployee'])->name('employees.update');
    });
});
