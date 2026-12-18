<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\MicrosoftController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\PolicyTypeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserRoleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Routes for the policy approval system only.
|
*/

Route::get('/health', function () {
    try {
        \Illuminate\Support\Facades\DB::select('select 1');

        return response()->json(['status' => 'ok', 'database' => 'ok']);
    } catch (\Throwable) {
        return response()->json(['status' => 'error', 'database' => 'error'], 503);
    }
});

// Public department reads (needed by the login/register screens) use the
// general API limiter only — not the strict credential limiter below.
Route::get('/departments', [DepartmentController::class, 'index']);
Route::get('/departments/{id}', [DepartmentController::class, 'show']);

Route::middleware(['throttle:custom-throttle'])->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::get('/auth/google/redirect', [GoogleController::class, 'redirectToGoogle']);
    Route::get('/auth/google/callback', [GoogleController::class, 'handleGoogleCallback']);

    Route::get('/auth/microsoft/redirect', [MicrosoftController::class, 'redirectToMicrosoft']);
    Route::get('/auth/microsoft/callback', [MicrosoftController::class, 'handleMicrosoftCallback']);

    Route::get('/auth/verify-email/{id}', [AuthController::class, 'verifyEmail']);
    Route::get('/auth/verify-email/resend/{id}', [AuthController::class, 'resendVerificationEmail']);
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
});

Route::middleware(['auth:sanctum'])->group(function () {

    // Routes for Policies
    Route::get('/policies', [PolicyController::class, 'index']);
    Route::post('/policies', [PolicyController::class, 'store']);
    Route::get('/policies/due-for-review', [PolicyController::class, 'dueForReview']);
    Route::get('/policies/eligible-sponsors', [PolicyController::class, 'eligibleSponsors']);
    Route::post('/policies/{policy}/start-review', [PolicyController::class, 'startReview']);
    Route::put('/policies/{policy}/review-draft', [PolicyController::class, 'updateReviewDraft']);
    Route::get('/policies/{policy}', [PolicyController::class, 'show']);
    Route::put('/policies/{policy}', [PolicyController::class, 'update']);
    Route::delete('/policies/{policy}', [PolicyController::class, 'destroy']);
    Route::post('/policies/{policy}/submit', [PolicyController::class, 'submit']);
    Route::post('/policies/{policy}/approve', [PolicyController::class, 'approve']);
    Route::post('/policies/{policy}/request-revision', [PolicyController::class, 'requestRevision']);
    Route::post('/policies/{policy}/reject', [PolicyController::class, 'reject']);
    Route::post('/policies/{policy}/publish', [PolicyController::class, 'publish']);
    Route::post('/policies/{policy}/archive', [PolicyController::class, 'archive']);
    Route::get('/policies/{policy}/history', [PolicyController::class, 'history']);
    Route::post('/policies/{policy}/attachments', [PolicyController::class, 'storeAttachment']);
    Route::get('/policies/{policy}/attachments/{attachment}/download', [PolicyController::class, 'downloadAttachment']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);

    // Policy categories and types (read for any authenticated user once loaded)
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/policy-types', [PolicyTypeController::class, 'index']);

    // Mutations are limited to assurance / admin users.
    Route::middleware(['role:assurance,admin,super-admin'])->group(function () {
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

        Route::post('/policy-types', [PolicyTypeController::class, 'store']);
        Route::put('/policy-types/{policyType}', [PolicyTypeController::class, 'update']);
        Route::delete('/policy-types/{policyType}', [PolicyTypeController::class, 'destroy']);
    });

    // Department mutations: admin + super-admin only (reads stay open).
    Route::middleware(['role:admin,super-admin'])->group(function () {
        Route::post('/departments', [DepartmentController::class, 'store']);
        Route::put('/departments/{department}', [DepartmentController::class, 'update']);
        Route::patch('/departments/{department}', [DepartmentController::class, 'update']);
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy']);
    });

    // User roles Routes
    Route::get('/users/roles', [UserRoleController::class, 'index']);
    Route::get('/users/roles/{id}', [UserRoleController::class, 'show']);

    // Only a super-admin can change roles.
    Route::middleware(['role:super-admin'])->group(function () {
        Route::post('/users/roles', [UserRoleController::class, 'store']);
        Route::put('/users/roles/{id}', [UserRoleController::class, 'update']);
        Route::delete('/users/roles/{id}', [UserRoleController::class, 'destroy']);
    });

    Route::get('/users/department/{id}', [UserController::class, 'getByDepartment']); //all users with same department id

    Route::get('/users/profile', [UserController::class, 'userProfile']);
    Route::put('/users/profile', [UserController::class, 'updateProfile']);

    Route::post('/auth/logout', [AuthController::class, 'logout']);
});

// Bulk user creation: Super Admin only.
Route::middleware(['auth:sanctum', 'role:super-admin'])->group(function () {
    Route::post('/users/bulk', [UserController::class, 'bulkStore']);
});

Route::middleware(['auth:sanctum', 'role:admin,super-admin'])->group(function () {
    Route::apiResource('users', UserController::class);
});

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return new \App\Http\Resources\UserResource($request->user()->load(['userRole', 'department']));
});
