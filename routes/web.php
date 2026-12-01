<?php

use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RequestTypeController;
// Authentication
use App\Http\Controllers\Admin\UserManagementController;
// Administrator Sistem
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentRequests\ApprovalDecisionController;
use App\Http\Controllers\PaymentRequests\DisbursementController;
use App\Http\Controllers\PaymentRequests\DisbursementViewController;
use App\Http\Controllers\PaymentRequests\PaymentRequestViewController;
// PM
use App\Http\Controllers\PM\PaymentRequestController;
// Pengajuan bersama lintas role
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.store');

});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])->group(function () {
    Route::middleware('role:Administrator Sistem')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/preview', [ReportController::class, 'preview'])->name('preview');
        Route::get('/download', [ReportController::class, 'download'])->name('download');
    });

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Monitoring Persetujuan untuk Administrator Sistem
    |--------------------------------------------------------------------------
    */

    Route::get('/approvals', [PaymentRequestViewController::class, 'index'])
        ->name('approvals.monitor');

    /*
    |--------------------------------------------------------------------------
    | Pencairan dan Riwayat Pencairan
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:Head Admin Finance,Administrator Sistem')
        ->prefix('disbursements')
        ->name('disbursements.')
        ->group(function () {
            Route::get(
                '/',
                [DisbursementViewController::class, 'index']
            )->name('index');

            Route::get(
                '/history',
                [DisbursementViewController::class, 'history']
            )->name('history');
        });

    /*
    |--------------------------------------------------------------------------
    | Logout
    |--------------------------------------------------------------------------
    */

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    /*
    |--------------------------------------------------------------------------
    | Administrator Sistem - Manajemen Pengguna
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:Administrator Sistem')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::get('/access-check', function () {
                return response()->json([
                    'message' => 'Akses Administrator berhasil.',
                    'user' => Auth::user()->name,
                    'role' => Auth::user()->role->name,
                ]);
            })->name('access-check');

            Route::get('/users', [UserManagementController::class, 'index'])
                ->name('users.index');

            Route::post('/users', [UserManagementController::class, 'store'])
                ->name('users.store');

            Route::put('/users/{user}', [UserManagementController::class, 'update'])
                ->name('users.update');

            Route::patch('/users/{user}/status', [UserManagementController::class, 'toggleStatus'])
                ->name('users.status');

            Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])
                ->name('users.destroy');

        });

    /*
    |--------------------------------------------------------------------------
    | Administrator Sistem - Master Data Regional
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:Administrator Sistem')
        ->prefix('master-data')
        ->name('master-data.')
        ->group(function () {

            Route::get('/regions', [RegionController::class, 'index'])
                ->name('regions.index');

            Route::post('/regions', [RegionController::class, 'store'])
                ->name('regions.store');

            Route::put('/regions/{region}', [RegionController::class, 'update'])
                ->name('regions.update');

            Route::patch('/regions/{region}/status', [RegionController::class, 'toggleStatus'])
                ->name('regions.status');

            Route::delete('/regions/{region}', [RegionController::class, 'destroy'])
                ->name('regions.destroy');

            /*
            |--------------------------------------------------------------------------
            | Master Data Proyek
            |--------------------------------------------------------------------------
            */

            Route::get('/projects', [ProjectController::class, 'index'])
                ->name('projects.index');

            Route::post('/projects', [ProjectController::class, 'store'])
                ->name('projects.store');

            Route::put('/projects/{project}', [ProjectController::class, 'update'])
                ->name('projects.update');

            Route::patch('/projects/{project}/status', [ProjectController::class, 'toggleStatus'])
                ->name('projects.status');

            Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])
                ->name('projects.destroy');

            /*
            |--------------------------------------------------------------------------
            | Master Data Jenis Pengajuan
            |--------------------------------------------------------------------------
            */

            Route::get('/request-types', [RequestTypeController::class, 'index'])
                ->name('request-types.index');

            Route::post('/request-types', [RequestTypeController::class, 'store'])
                ->name('request-types.store');

            Route::put('/request-types/{requestType}', [RequestTypeController::class, 'update'])
                ->name('request-types.update');

            Route::patch(
                '/request-types/{requestType}/status',
                [RequestTypeController::class, 'toggleStatus']
            )->name('request-types.status');

            Route::delete('/request-types/{requestType}', [RequestTypeController::class, 'destroy'])
                ->name('request-types.destroy');

        });

    /*
    |--------------------------------------------------------------------------
    | Payment Requests - Akses Bersama Semua Role
    |--------------------------------------------------------------------------
    |
    | Semua role yang berwenang dapat melihat pengajuan.
    | Hak akses detail dan pembatasan draft diperiksa controller.
    | Tindakan keputusan dan pencairan memakai middleware role terpisah.
    |
    */

    Route::prefix('payment-requests')
        ->name('payment-requests.')
        ->group(function () {

            Route::get(
                '/',
                [PaymentRequestViewController::class, 'index']
            )->name('index');

            Route::post(
                '/{paymentRequest}/decisions',
                [ApprovalDecisionController::class, 'store']
            )
                ->middleware('role:Admin Finance,PM Office,Head Admin Finance,Owner')
                ->name('decisions.store');

            Route::post(
                '/{paymentRequest}/disbursements',
                [DisbursementController::class, 'store']
            )
                ->middleware('role:Head Admin Finance')
                ->name('disbursements.store');

            Route::get(
                '/{paymentRequest}/approval-histories/{approvalHistory}/signature',
                [PaymentRequestViewController::class, 'previewApprovalSignature']
            )->name('approval-histories.signature');

            Route::get(
                '/{paymentRequest}/disbursements/{disbursement}/proof',
                [PaymentRequestViewController::class, 'previewDisbursementProof']
            )->name('disbursements.proof');

            Route::get(
                '/{paymentRequest}/attachments/{attachment}/preview',
                [PaymentRequestViewController::class, 'previewAttachment']
            )->name('attachments.preview');

            Route::get(
                '/{paymentRequest}',
                [PaymentRequestViewController::class, 'show']
            )->name('show');

        });

});

/*
|--------------------------------------------------------------------------
| PM - Pengelolaan Pengajuan
|--------------------------------------------------------------------------
|
| PM tetap menggunakan route khusus untuk membuat, mengedit,
| mengirim, menghapus draft, dan melihat pengajuan miliknya.
|
*/

Route::middleware([
    'auth',
    'active',
    'role:PM',
])
    ->prefix('pm')
    ->name('pm.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Daftar Pengajuan PM
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/payment-requests',
            [PaymentRequestController::class, 'index']
        )->name('payment-requests.index');

        /*
        |--------------------------------------------------------------------------
        | Formulir Pengajuan
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/payment-requests/create',
            [PaymentRequestController::class, 'create']
        )->name('payment-requests.create');

        Route::post(
            '/payment-requests',
            [PaymentRequestController::class, 'store']
        )->name('payment-requests.store');

        /*
        |--------------------------------------------------------------------------
        | Preview Dokumen
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/payment-requests/{paymentRequest}/attachments/{attachment}/preview',
            [PaymentRequestController::class, 'previewAttachment']
        )->name('payment-requests.attachments.preview');

        /*
        |--------------------------------------------------------------------------
        | Detail Pengajuan
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/payment-requests/{paymentRequest}',
            [PaymentRequestController::class, 'show']
        )->name('payment-requests.show');

        /*
        |--------------------------------------------------------------------------
        | Edit Pengajuan
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/payment-requests/{paymentRequest}/edit',
            [PaymentRequestController::class, 'edit']
        )->name('payment-requests.edit');

        Route::put(
            '/payment-requests/{paymentRequest}',
            [PaymentRequestController::class, 'update']
        )->name('payment-requests.update');

        /*
        |--------------------------------------------------------------------------
        | Kirim Pengajuan
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '/payment-requests/{paymentRequest}/submit',
            [PaymentRequestController::class, 'submit']
        )->name('payment-requests.submit');

        /*
        |--------------------------------------------------------------------------
        | Hapus Draft
        |--------------------------------------------------------------------------
        */

        Route::delete(
            '/payment-requests/{paymentRequest}',
            [PaymentRequestController::class, 'destroy']
        )->name('payment-requests.destroy');

    });

/*
|--------------------------------------------------------------------------
| Default Redirect
|--------------------------------------------------------------------------
*/

Route::redirect('/', '/dashboard');
