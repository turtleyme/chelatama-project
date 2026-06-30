<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\MonthlyReportController;
use App\Http\Controllers\PaymentAccountController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectCapitalController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectManagerController;
use App\Http\Controllers\UserAccessController;
use App\Http\Controllers\WorkTypeController;
use App\Models\Client;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectManager;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $recentProjects = Project::with(['client', 'projectManager', 'payments'])
        ->latest()
        ->limit(4)
        ->get();

    $recentPayments = Payment::with('project.client')
        ->latest('payment_date')
        ->limit(3)
        ->get();

    $totalProjectValue = (float) Project::sum('total_project');
    $totalPaid = (float) Payment::sum('amount');

    return view('welcome', [
        'projectCount' => Project::count(),
        'clientCount' => Client::count(),
        'managerCount' => ProjectManager::count(),
        'totalProjectValue' => $totalProjectValue,
        'totalPaid' => $totalPaid,
        'outstandingTotal' => max(0, $totalProjectValue - $totalPaid),
        'paidPercent' => $totalProjectValue > 0 ? min(100, round(($totalPaid / $totalProjectValue) * 100)) : 0,
        'activeProjects' => Project::where('status', 'on-progress')->count(),
        'completedProjects' => Project::where('status', 'selesai')->count(),
        'unpaidProjects' => Project::where('status', 'planning')->count(),
        'recentProjects' => $recentProjects,
        'featuredProject' => $recentProjects->first(),
        'recentPayments' => $recentPayments,
    ]);
})->name('home');

Route::get('/dashboard', function () {
    $projects = Project::with(['client', 'payments'])->latest()->limit(5)->get();

    return view('dashboard', [
        'projectCount' => Project::count(),
        'clientCount' => Client::count(),
        'managerCount' => ProjectManager::count(),
        'totalProjectValue' => Project::sum('total_project'),
        'totalPaid' => Payment::sum('amount'),
        'activeProjects' => Project::where('status', 'on-progress')->count(),
        'completedProjects' => Project::where('status', 'selesai')->count(),
        'recentProjects' => $projects,
        'recentPayments' => Payment::with('project.client')->latest('payment_date')->limit(4)->get(),
        'outstandingProjects' => Project::with('client')->latest()->get()->filter(fn ($project) => $project->outstanding_balance > 0)->take(3),
    ]);
})->middleware(['auth'])->name('dashboard');

Route::middleware(['auth', 'permission:projects.view'])->group(function () {
    Route::get('/projects', [ProjectController::class, 'index'])
        ->name('projects.index');
});

Route::middleware(['auth', 'permission:projects.create'])->group(function () {
    Route::get('/projects/create', [ProjectController::class, 'create'])
        ->name('projects.create');

    Route::post('/projects', [ProjectController::class, 'store'])
        ->name('projects.store');

    Route::post('/projects/import-csv', [ProjectController::class, 'importCsv'])
        ->name('projects.import-csv');
});

Route::middleware(['auth', 'permission:projects.update'])->group(function () {
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])
        ->name('projects.edit');

    Route::put('/projects/{project}', [ProjectController::class, 'update'])
        ->name('projects.update');
});

Route::middleware(['auth', 'permission:projects.delete'])->group(function () {
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])
        ->name('projects.destroy');
});

Route::get('/projects/{project}', [ProjectController::class, 'show'])
    ->middleware(['auth', 'permission:projects.view'])
    ->name('projects.show');

Route::get('/project-capitals', [ProjectCapitalController::class, 'index'])
    ->middleware(['auth', 'permission:projects.view'])
    ->name('project-capitals.index');

Route::post('/project-capitals', [ProjectCapitalController::class, 'store'])
    ->middleware(['auth', 'permission:projects.create'])
    ->name('project-capitals.store');

Route::put('/project-capitals/{projectCapital}', [ProjectCapitalController::class, 'update'])
    ->middleware(['auth', 'permission:projects.update'])
    ->name('project-capitals.update');

Route::delete('/project-capitals/{projectCapital}', [ProjectCapitalController::class, 'destroy'])
    ->middleware(['auth', 'permission:projects.delete'])
    ->name('project-capitals.destroy');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/shared/project-managers/{projectManager}/pdf', [ProjectManagerController::class, 'sharedPdf'])
    ->middleware('signed')
    ->name('project-managers.shared-pdf');

Route::middleware('auth')->group(function () {
    Route::get('/project-managers/{projectManager}/excel', [ProjectManagerController::class, 'excel'])
        ->middleware('permission:project_managers.export')
        ->name('project-managers.excel');

    Route::get('/project-managers/{projectManager}/pdf', [ProjectManagerController::class, 'pdf'])
        ->middleware('permission:project_managers.export')
        ->name('project-managers.pdf');

    Route::get('/project-managers/{projectManager}/whatsapp', [ProjectManagerController::class, 'whatsapp'])
        ->middleware('permission:project_managers.export')
        ->name('project-managers.whatsapp');
});

Route::middleware(['auth', 'permission:project_managers.view'])->group(function () {
    Route::get('/project-managers', [ProjectManagerController::class, 'index'])
        ->name('project-managers.index');
});

Route::middleware(['auth', 'permission:project_managers.create'])->group(function () {
    Route::get('/project-managers/create', [ProjectManagerController::class, 'create'])
        ->name('project-managers.create');
    Route::post('/project-managers', [ProjectManagerController::class, 'store'])
        ->name('project-managers.store');
});

Route::middleware(['auth', 'permission:project_managers.update'])->group(function () {
    Route::get('/project-managers/{projectManager}/edit', [ProjectManagerController::class, 'edit'])
        ->name('project-managers.edit');
    Route::put('/project-managers/{projectManager}', [ProjectManagerController::class, 'update'])
        ->name('project-managers.update');
    Route::patch('/project-managers/{projectManager}', [ProjectManagerController::class, 'update']);
});

Route::delete('/project-managers/{projectManager}', [ProjectManagerController::class, 'destroy'])
    ->middleware(['auth', 'permission:project_managers.delete'])
    ->name('project-managers.destroy');

Route::get('/project-managers/{projectManager}', [ProjectManagerController::class, 'show'])
    ->middleware(['auth', 'permission:project_managers.view'])
    ->name('project-managers.show');

Route::middleware(['auth', 'permission:payments.view'])->group(function () {
    Route::get('/payments', [PaymentController::class, 'projects'])
        ->name('payments.index');
    Route::get('/payments/export/csv', [PaymentController::class, 'csv'])
        ->name('payments.csv');
    Route::get('/payments/export/pdf', [PaymentController::class, 'pdf'])
        ->name('payments.pdf');

    Route::get('/projects/{project}/payments', [PaymentController::class, 'index'])
        ->name('projects.payments.index');

    Route::get('/projects/{project}/payments/manage', [PaymentController::class, 'index'])
        ->name('projects.payments.manage');
});

Route::middleware(['auth', 'permission:payments.create'])->group(function () {
    Route::post('/payments', [PaymentController::class, 'storeDirect'])
        ->name('payments.store');

    Route::post('/projects/{project}/payments', [PaymentController::class, 'store'])
        ->name('projects.payments.store');

    Route::post('/payment-accounts', [PaymentAccountController::class, 'store'])
        ->name('payment-accounts.store');
});

Route::middleware(['auth', 'permission:payments.update'])->group(function () {
    Route::get('/payments/{payment}/edit', [PaymentController::class, 'edit'])
        ->name('payments.edit');

    Route::put('/payments/{payment}', [PaymentController::class, 'update'])
        ->name('payments.update');

    Route::put('/payment-accounts/{paymentAccount}', [PaymentAccountController::class, 'update'])
        ->name('payment-accounts.update');
});

Route::middleware(['auth', 'permission:payments.delete'])->group(function () {
    Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])
        ->name('payments.destroy');

    Route::delete('/payment-accounts/{paymentAccount}', [PaymentAccountController::class, 'destroy'])
        ->name('payment-accounts.destroy');
});

Route::middleware(['auth', 'permission:clients.view'])->group(function () {
    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
});

Route::middleware(['auth', 'permission:clients.create'])->group(function () {
    Route::get('/clients/create', [ClientController::class, 'create'])->name('clients.create');
    Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
});

Route::middleware(['auth', 'permission:clients.update'])->group(function () {
    Route::get('/clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
    Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::patch('/clients/{client}', [ClientController::class, 'update']);
});

Route::delete('/clients/{client}', [ClientController::class, 'destroy'])
    ->middleware(['auth', 'permission:clients.delete'])
    ->name('clients.destroy');

Route::middleware(['auth', 'permission:work_types.manage'])->group(function () {
    Route::get('/work-types', [WorkTypeController::class, 'index'])->name('work-types.index');
    Route::post('/work-types', [WorkTypeController::class, 'store'])->name('work-types.store');
    Route::patch('/work-types/bulk-category', [WorkTypeController::class, 'bulkUpdateCategory'])
        ->name('work-types.bulk-category');
    Route::delete('/work-types/bulk-destroy', [WorkTypeController::class, 'bulkDestroy'])
        ->name('work-types.bulk-destroy');
    Route::put('/work-types/{work_type}', [WorkTypeController::class, 'update'])->name('work-types.update');
    Route::patch('/work-types/{work_type}', [WorkTypeController::class, 'update']);
    Route::delete('/work-types/{work_type}', [WorkTypeController::class, 'destroy'])->name('work-types.destroy');
});

Route::middleware(['auth', 'permission:reports.view'])->group(function () {
    Route::get('/reports/monthly', [MonthlyReportController::class, 'index'])
        ->name('reports.monthly');
});

Route::middleware(['auth', 'permission:reports.export'])->group(function () {
    Route::get('/reports/monthly/csv', [MonthlyReportController::class, 'csv'])
        ->name('reports.monthly.csv');

    Route::get('/reports/monthly/pdf', [MonthlyReportController::class, 'pdf'])
        ->name('reports.monthly.pdf');
});

Route::resource('users', UserAccessController::class)
    ->except(['show'])
    ->middleware(['auth', 'permission:users.manage']);

require __DIR__.'/auth.php';
