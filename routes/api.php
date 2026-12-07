<?php

use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\BylawsComplianceController;
use App\Http\Controllers\Api\V1\MemberApiController;
use App\Http\Controllers\Api\V1\NonMemberApiController;
use App\Http\Controllers\Api\V1\OperatorApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'service' => 'sadaco-api',
        'version' => 'v1',
    ]))->name('health');

    Route::prefix('auth')->middleware('throttle:30,1')->group(function (): void {
        Route::post('/register', [AuthApiController::class, 'register'])->name('auth.register');
        Route::post('/login', [AuthApiController::class, 'login'])->name('auth.login');
    });

    Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function (): void {
        Route::get('/auth/me', [AuthApiController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthApiController::class, 'logout'])->name('auth.logout');

        Route::get('/non-member/status', [NonMemberApiController::class, 'status'])
            ->middleware('role:non_member')
            ->name('non-member.status');

        Route::middleware(['active.account', 'role:member'])
            ->prefix('member')
            ->name('member.')
            ->group(function (): void {
                Route::get('/dashboard', [MemberApiController::class, 'dashboard'])->name('dashboard');
                Route::get('/standing', [BylawsComplianceController::class, 'standing'])->name('standing');
                Route::post('/loan-preview', [BylawsComplianceController::class, 'loanPreview'])->name('loan-preview');
                Route::get('/passbook', [MemberApiController::class, 'passbook'])->name('passbook');
                Route::get('/loans', [MemberApiController::class, 'loans'])->name('loans.index');
                Route::post('/loans', [MemberApiController::class, 'storeLoan'])->name('loans.store');
                Route::get('/facilities', [MemberApiController::class, 'facilities'])->name('facilities');
                Route::post('/bookings', [MemberApiController::class, 'storeBooking'])->name('bookings.store');
                Route::get('/notifications', [MemberApiController::class, 'notifications'])->name('notifications');
                Route::post('/notifications/{id}/read', [MemberApiController::class, 'markNotificationRead'])->name('notifications.read');
            });

        Route::middleware(['active.account', 'role:non_member'])
            ->prefix('non-member')
            ->name('non-member.')
            ->group(function (): void {
                Route::get('/facilities', [NonMemberApiController::class, 'facilities'])->name('facilities');
                Route::post('/bookings', [NonMemberApiController::class, 'storeBooking'])->name('bookings.store');
                Route::get('/membership', [NonMemberApiController::class, 'membership'])->name('membership.index');
                Route::post('/membership', [NonMemberApiController::class, 'storeMembership'])->name('membership.store');
            });

        Route::middleware(['active.account', 'role:machine_operator'])
            ->prefix('operator')
            ->name('operator.')
            ->group(function (): void {
                Route::get('/jobs', [OperatorApiController::class, 'jobs'])->name('jobs');
                Route::patch('/jobs/{jobOrder}/status', [OperatorApiController::class, 'updateStatus'])->name('jobs.status');
                Route::post('/jobs/{jobOrder}/outputs', [OperatorApiController::class, 'recordOutput'])->name('jobs.outputs');
                Route::get('/history', [OperatorApiController::class, 'history'])->name('history');
                Route::post('/maintenance', [OperatorApiController::class, 'storeMaintenance'])->name('maintenance.store');
            });
    });
});
