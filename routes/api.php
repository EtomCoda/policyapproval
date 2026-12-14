<?php

use App\Models\Priority;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\PriorityController;
use App\Http\Controllers\ResponseController;
use App\Http\Controllers\UserRoleController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\DocRoomRequestController;
use App\Http\Controllers\DocRoomStatusController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\MicrosoftController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware(['throttle:custom-throttle'])->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::get('/auth/google/redirect', [GoogleController::class, 'redirectToGoogle']);
    Route::get('/auth/google/callback', [GoogleController::class, 'handleGoogleCallback']);

    Route::get('/auth/microsoft/redirect', [MicrosoftController::class, 'redirectToMicrosoft']);
    Route::get('/auth/microsoft/callback', [MicrosoftController::class, 'handleMicrosoftCallback']);

    Route::post('/tickets/guest', [TicketController::class, 'storeGuestTicket']);

    Route::post('/docroom/requests/guest', [DocRoomRequestController::class, 'storeGuestRequest']);
    Route::get('/docroom/statuses', [DocRoomStatusController::class, 'index']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    Route::get('/categories/department/{departmentId}', [CategoryController::class, 'getByDepartmentId']);
    Route::get('/categories/parent/{parentId}', [CategoryController::class, 'getByParentId']); //all categories with same parent id
    Route::get('/categories/parent/{parentId}/department/{departmentId}', [CategoryController::class, 'getByParentAndDepartment']); //all categories with same parent id and department id

    route::get('/departments', [DepartmentController::class, 'index']); //all departments
    route::get('/departments/{id}', [DepartmentController::class, 'show']); //department by id

    route::get('/statuses', [StatusController::class, 'index']); //all statuses
    route::get('/statuses/{id}', [StatusController::class, 'show']); //status by id

    route::get('/priorities', [PriorityController::class, 'index']); //
    route::get('/priorities/{id}', [PriorityController::class, 'show']); //

    route::get('/locations', [LocationController::class, 'index']); //all locations
    route::get('/locations/{id}', [LocationController::class, 'show']); //location by id
    route::get('/locations/parent/{parentId}', [LocationController::class, 'getByParentId']); //all locations with same parent id
    route::get('/locations/trace/{id}', [LocationController::class, 'getAllParentId']); //all parent locations of current location id

	Route::get('/faqs', [FaqController::class, 'index']);
    Route::get('/faqs/{id}', [FaqController::class, 'show']);
	Route::get('/faqs/categories/{id}', [FaqController::class, 'getByCategoryId']);

    Route::get('/auth/verify-email/{id}', [AuthController::class, 'verifyEmail']);
    Route::get('/auth/verify-email/resend/{id}', [AuthController::class, 'resendVerificationEmail']);
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
});

//Route::middleware(['auth:sanctum', 'throttle:custom-throttle'])->group(function () {
Route::middleware(['auth:sanctum'])->group(function () {

    //Routes for Policies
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

    //Routes for Tickets
    //Route::apiResource('tickets', TicketController::class);
    Route::get('/tickets', [TicketController::class, 'index']);
    Route::get('/tickets/{id}', [TicketController::class, 'show']);
    Route::get('/tickets/user/{id}', [TicketController::class, 'getByUserId']); //all requests with same user id
    Route::get('/tickets/department/{id}', [TicketController::class, 'getByDepartment']); //all requests with same department id
    Route::get('/tickets/status/{id}', [TicketController::class, 'getByStatus']); //all requests with same department id
    Route::post('/tickets', [TicketController::class, 'store']);
    Route::put('/tickets/{id}', [TicketController::class, 'update']); //add to controller
    Route::put('/tickets/status/{id}', [TicketController::class, 'updateStatus']); //add to controller
    Route::get('/tickets/adminname/{id}', [TicketController::class, 'getAssignedAdminName']); //all tickets with same assigned admin name
    Route::delete('/tickets/{id}', [TicketController::class, 'destroy']); //add to controller

    Route::get('/tickets/admin/{adminId}', [TicketController::class, 'getByAssignedAdmin']);
    Route::put('/tickets/reassign/{id}', [TicketController::class, 'reassignTicket']); //add to controller

    // Routes for
    //Route::resource('tickets', TicketController::class);

    // Routes for Responses
    Route::get('/responses', [ResponseController::class, 'index']);
    Route::post('/responses', [ResponseController::class, 'store']);
    Route::get('/responses/{id}', [ResponseController::class, 'show']);
    Route::get('/responses/ticket/{id}', [ResponseController::class, 'getByTicketId']); //all responses with same request id
    Route::put('/responses/{id}', [ResponseController::class, 'update']);
    Route::get('/responses/respondername/{id}', [ResponseController::class, 'getResponderName']);
    Route::delete('/responses/{id}', [ResponseController::class, 'destroy']);

    //Routes for Categories
    Route::apiResource('categories', CategoryController::class)->except(['index', 'show', 'getByDepartmentId', 'getByParentId', 'getByParentAndDepartment', 'destroy']);

    // Department Routes
    Route::apiResource('departments', DepartmentController::class)->except(['index', 'show']); //apiResource has create,store,..... without need to enter manually

    // Status Routes
    Route::apiResource('statuses', StatusController::class)->except(['index', 'show']);

    // Priority Routes
    Route::apiResource('priorities', PriorityController::class)->except(['index', 'show']);

    //Location Routes
    Route::apiResource('locations', LocationController::class)->except(['index', 'show', 'getByParentId']);

    //User roles Routes
    //Route::apiResource('userroles', \App\Http\Controllers\UserRoleController::class)->except(['index', 'show']);
    Route::get('/users/roles', [UserRoleController::class, 'index']);
    Route::post('/users/roles', [UserRoleController::class, 'store']);
    Route::get('/users/roles/{id}', [UserRoleController::class, 'show']);
    Route::put('/users/roles/{id}', [UserRoleController::class, 'update']);
    Route::delete('/users/roles/{id}', [UserRoleController::class, 'destroy']);

	Route::get('/users/department/{id}', [UserController::class, 'getByDepartment']); //all users with same department id

    Route::get('/users/profile', [UserController::class, 'userProfile']);
    Route::put('/users/profile', [UserController::class, 'updateProfile']);

    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Document Room Service Request routes
    Route::get('/docroom/requests', [DocRoomRequestController::class, 'index']);
    Route::get('/docroom/requests/{uuid}', [DocRoomRequestController::class, 'show']);
    Route::post('/docroom/requests', [DocRoomRequestController::class, 'store']);
    Route::get('/docroom/requests/user/{id}', [DocRoomRequestController::class, 'getByUserId']);
    Route::get('/docroom/requests/department/{id}', [DocRoomRequestController::class, 'getByDepartment']);
    Route::get('/docroom/attachments/{id}/download', [DocRoomRequestController::class, 'downloadAttachment']);
});

Route::middleware(['auth:sanctum', 'role:support1,support2,executive,admin,super-admin'])->group(function () {
	Route::get('/reports/admin/{id}', [TicketController::class, 'reportBySupportUser']);

	// Incident routes
	Route::apiResource('incidents', IncidentController::class);
	Route::post('/incidents/{incident}/submit', [IncidentController::class, 'submit']);
	Route::post('/incidents/{incident}/approve', [IncidentController::class, 'approve']);
	Route::post('/incidents/{incident}/reject', [IncidentController::class, 'reject']);
	Route::post('/incidents/generate-report', [IncidentController::class, 'generateReport']);
});

Route::middleware(['auth:sanctum', 'role:docroom-staff,admin,super-admin'])->group(function () {
	Route::put('/docroom/requests/status/{uuid}', [DocRoomRequestController::class, 'updateStatus']);
	Route::put('/docroom/requests/assign/{uuid}', [DocRoomRequestController::class, 'assign']);
});

Route::middleware(['auth:sanctum', 'role:executive,admin,super-admin'])->group(function () {
    /* // Department Routes
    Route::apiResource('departments', DepartmentController::class); //apiResource has create,store,..... without need to enter manually

    // Status Routes
    Route::apiResource('statuses', StatusController::class);

    //Route::apiResource('priorities', PriorityController::class);
    */

	Route::get('/reports', [TicketController::class, 'report']);
	Route::get('/reports/department/{id}', [TicketController::class, 'reportByDepartment']);
    Route::apiResource('users', UserController::class);
});

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    //Route::get('/admin', [AdminController::class, 'index']);
});

Route::middleware(['auth:sanctum', 'role:super-admin'])->group(function () {
	Route::apiResource('faqs', FaqController::class)->except(['index', 'show']);
	Route::delete('/ticket/all', [TicketController::class, 'deleteAll']); //add to controller
	Route::delete('/response/all', [ResponseController::class, 'deleteAll']); //add to controller
	Route::delete('/docroom/requests/{uuid}', [DocRoomRequestController::class, 'destroy']);
});

Route::middleware(['auth:sanctum', 'role:executive,admin,super-admin'])->group(function () {
	Route::get('/analysis/tickets', [AnalysisController::class, 'ticketsAnalytics']);
	Route::get('/analysis/incidents', [AnalysisController::class, 'incidentsAnalytics']);
});
