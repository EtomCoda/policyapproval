<?php

namespace App\Swagger;

/**
 * @OA\OpenApi(
 *     security={{"sanctum":{}}}
 * )
 * @OA\Info(
 *     title="LBS Policy Approval API",
 *     version="1.0.0",
 *     description="API reference for authentication, users, roles, departments and the policy approval workflow. Protected operations use a Laravel Sanctum bearer token."
 * )
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="Personal Access Token"
 * )
 *
 * @OA\PathItem(
 *     path="/api/auth/login",
 *     @OA\Post(operationId="postOperation001", *         tags={"Auth"},
 *         summary="Log in and receive a Sanctum token",
 *         security={},
 *         @OA\RequestBody(required=true, @OA\JsonContent(required={"email","password"}, @OA\Property(property="email", type="string", format="email"), @OA\Property(property="password", type="string", format="password"))),
 *         @OA\Response(response=200, description="Authenticated; response contains token"),
 *         @OA\Response(response=401, description="Invalid credentials"),
 *         @OA\Response(response=422, description="Validation error")
 *     )
 * )
 * @OA\PathItem(
 *     path="/api/auth/logout",
 *     @OA\Post(operationId="postOperation002", tags={"Auth"}, summary="Revoke the current Sanctum token", @OA\Response(response=200, description="Logged out"))
 * )
 * @OA\PathItem(
 *     path="/api/auth/google/redirect",
 *     @OA\Get(operationId="getOperation001", tags={"Auth"}, summary="Begin Google OAuth login", security={}, @OA\Response(response=302, description="Redirects to Google"))
 * )
 * @OA\PathItem(
 *     path="/api/auth/google/callback",
 *     @OA\Get(operationId="getOperation002", tags={"Auth"}, summary="Handle the Google OAuth callback", security={}, @OA\Response(response=302, description="Completes Google login"))
 * )
 * @OA\PathItem(
 *     path="/api/auth/microsoft/redirect",
 *     @OA\Get(operationId="getOperation003", tags={"Auth"}, summary="Begin Microsoft OAuth login", security={}, @OA\Response(response=302, description="Redirects to Microsoft"))
 * )
 * @OA\PathItem(
 *     path="/api/auth/microsoft/callback",
 *     @OA\Get(operationId="getOperation004", tags={"Auth"}, summary="Handle the Microsoft OAuth callback", security={}, @OA\Response(response=302, description="Completes Microsoft login"))
 * )
 * @OA\PathItem(
 *     path="/api/auth/verify-email/{id}",
 *     parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation005", tags={"Auth"}, summary="Verify a user's email address", security={}, @OA\Response(response=200, description="Verification result"))
 * )
 * @OA\PathItem(
 *     path="/api/auth/verify-email/resend/{id}",
 *     parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation006", tags={"Auth"}, summary="Resend the email verification link", security={}, @OA\Response(response=200, description="Verification email request handled"))
 * )
 * @OA\PathItem(
 *     path="/api/auth/forgot-password",
 *     @OA\Post(operationId="postOperation003", tags={"Auth"}, summary="Request a password reset link", security={}, @OA\RequestBody(required=true, @OA\JsonContent(required={"email"}, @OA\Property(property="email", type="string", format="email"))), @OA\Response(response=200, description="Reset-link request handled"))
 * )
 * @OA\PathItem(
 *     path="/api/auth/reset-password",
 *     @OA\Post(operationId="postOperation004", tags={"Auth"}, summary="Reset a password using a reset token", security={}, @OA\RequestBody(required=true, @OA\JsonContent(required={"token","email","password","password_confirmation"}, @OA\Property(property="token", type="string"), @OA\Property(property="email", type="string", format="email"), @OA\Property(property="password", type="string", format="password"), @OA\Property(property="password_confirmation", type="string", format="password"))), @OA\Response(response=200, description="Password reset result"))
 * )
 *
 * @OA\PathItem(path="/api/departments", @OA\Get(operationId="getDepartments", tags={"Departments"}, summary="List departments", security={}, @OA\Response(response=200, description="Departments")), @OA\Post(operationId="postDepartments", tags={"Departments"}, summary="Create a department", @OA\RequestBody(required=true, @OA\JsonContent(required={"name"}, @OA\Property(property="name", type="string"), @OA\Property(property="hod_id", type="array", @OA\Items(type="integer")), @OA\Property(property="icon", type="string"))), @OA\Response(response=201, description="Department created")))
 * @OA\PathItem(path="/api/departments/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getDepartmentsById", tags={"Departments"}, summary="Get a department", security={}, @OA\Response(response=200, description="Department details")), @OA\Put(operationId="putDepartmentsById", tags={"Departments"}, summary="Update a department", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"))), @OA\Response(response=200, description="Department updated")), @OA\Patch(operationId="patchDepartmentsById", tags={"Departments"}, summary="Partially update a department", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"))), @OA\Response(response=200, description="Department updated")), @OA\Delete(operationId="deleteDepartmentsById", tags={"Departments"}, summary="Delete a department", @OA\Response(response=200, description="Department deleted")))
 *
 * @OA\PathItem(path="/api/users/profile", @OA\Get(operationId="getUsersProfile", tags={"Users"}, summary="Get the authenticated user's profile", @OA\Response(response=200, description="User profile")), @OA\Put(operationId="putUsersProfile", tags={"Users"}, summary="Update the authenticated user's profile", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"))), @OA\Response(response=200, description="Profile updated")))
 * @OA\PathItem(path="/api/users/department/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getUsersDepartmentById", tags={"Users"}, summary="List users in a department", @OA\Response(response=200, description="Department users")))
 * @OA\PathItem(path="/api/users/roles", @OA\Get(operationId="getUsersRoles", tags={"User roles"}, summary="List user roles", @OA\Response(response=200, description="User roles")), @OA\Post(operationId="postUsersRoles", tags={"User roles"}, summary="Create a user role", @OA\RequestBody(required=true, @OA\JsonContent(required={"name","is_admin"}, @OA\Property(property="name", type="string"), @OA\Property(property="is_admin", type="boolean"))), @OA\Response(response=201, description="Role created")))
 * @OA\PathItem(path="/api/users/roles/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getUsersRolesById", tags={"User roles"}, summary="Get a user role", @OA\Response(response=200, description="Role details")), @OA\Put(operationId="putUsersRolesById", tags={"User roles"}, summary="Update a user role", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"), @OA\Property(property="is_admin", type="boolean"))), @OA\Response(response=200, description="Role updated")), @OA\Delete(operationId="deleteUsersRolesById", tags={"User roles"}, summary="Delete a user role", @OA\Response(response=200, description="Role deleted")))
 * @OA\PathItem(path="/api/users", @OA\Get(operationId="getUsers", tags={"Users"}, summary="List users (admin or super-admin)", @OA\Response(response=200, description="Users")), @OA\Post(operationId="postUsers", tags={"Users"}, summary="Create a user", @OA\RequestBody(required=true, @OA\JsonContent(required={"name","email"}, @OA\Property(property="name", type="string"), @OA\Property(property="email", type="string", format="email"), @OA\Property(property="password", type="string", format="password"), @OA\Property(property="department_id", type="integer"), @OA\Property(property="user_role_id", type="integer"))), @OA\Response(response=201, description="User created")))
 * @OA\PathItem(path="/api/users/{user}", parameters={@OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getUsersByUser", tags={"Users"}, summary="Get a user", @OA\Response(response=200, description="User details")), @OA\Put(operationId="putUsersByUser", tags={"Users"}, summary="Update a user", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"), @OA\Property(property="email", type="string", format="email"), @OA\Property(property="department_id", type="integer"), @OA\Property(property="user_role_id", type="integer"))), @OA\Response(response=200, description="User updated")), @OA\Patch(operationId="patchUsersByUser", tags={"Users"}, summary="Partially update a user", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"), @OA\Property(property="email", type="string", format="email"), @OA\Property(property="department_id", type="integer"), @OA\Property(property="user_role_id", type="integer"))), @OA\Response(response=200, description="User updated")), @OA\Delete(operationId="deleteUsersByUser", tags={"Users"}, summary="Delete a user", @OA\Response(response=201, description="User deleted")))
 * @OA\PathItem(path="/api/user", @OA\Get(operationId="getUser", tags={"Users"}, summary="Get the authenticated user", @OA\Response(response=200, description="Authenticated user")))
 *
 * @OA\PathItem(path="/api/categories", @OA\Get(operationId="getCategories", tags={"Categories"}, summary="List policy categories with parents and children", @OA\Response(response=200, description="Categories")), @OA\Post(operationId="postCategories", tags={"Categories"}, summary="Create a category (assurance, admin or super-admin)", @OA\RequestBody(required=true, @OA\JsonContent(required={"name"}, @OA\Property(property="name", type="string"), @OA\Property(property="parent_id", type="integer", nullable=true))), @OA\Response(response=201, description="Category created")))
 * @OA\PathItem(path="/api/categories/{category}", parameters={@OA\Parameter(name="category", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Put(operationId="putCategoriesByCategory", tags={"Categories"}, summary="Update a category (assurance, admin or super-admin)", @OA\RequestBody(required=true, @OA\JsonContent(required={"name"}, @OA\Property(property="name", type="string"), @OA\Property(property="parent_id", type="integer", nullable=true))), @OA\Response(response=200, description="Category updated")), @OA\Delete(operationId="deleteCategoriesByCategory", tags={"Categories"}, summary="Delete a category (assurance, admin or super-admin)", @OA\Response(response=204, description="Category deleted")))
 * @OA\PathItem(path="/api/health", @OA\Get(operationId="getHealth", tags={"Health"}, summary="Health check", security={}, @OA\Response(response=200, description="API and database reachable")))
 * @OA\PathItem(path="/api/policies",
 *     @OA\Get(
 *         operationId="getPolicies",
 *         tags={"Policies"},
 *         summary="List policies the logged-in user can see",
 *         description="Admin and super-admin see all policies. Other roles see: policies they own; for a sponsor, policies in their department that are no longer drafts or revision-requested, plus policies in sponsor_review assigned to them, plus any policy they have voted on; for assurance, policies in assurance_compliance_review plus any policy they have voted on; for management, policies in management_review or approved plus any policy they have voted on. A user with several roles sees the union.",
 *         @OA\Parameter(name="scope", in="query", required=false, description="Filter on top of the visible list. mine = policies you own. department = policies in your department (none if you have no department). review = policies waiting at a review stage your role can act on; other roles get an empty list.", @OA\Schema(type="string", enum={"mine","department","review"})),
 *         @OA\Parameter(name="status", in="query", required=false, description="Policy status slug, for example draft, sponsor_review or published", @OA\Schema(type="string")),
 *         @OA\Parameter(name="department_id", in="query", required=false, description="Policy department ID", @OA\Schema(type="integer")),
 *         @OA\Parameter(name="search", in="query", required=false, description="Text search in title, policy_code and summary", @OA\Schema(type="string")),
 *         @OA\Parameter(name="per_page", in="query", required=false, description="Page size", @OA\Schema(type="integer", default=15)),
 *         @OA\Response(response=200, description="Paginated policy list"),
 *         @OA\Response(response=422, description="Invalid scope or filter value")
 *     ),
 *     @OA\Post(operationId="postPolicies", tags={"Policies"}, summary="Create a draft policy", @OA\RequestBody(required=true, @OA\JsonContent(required={"title"}, @OA\Property(property="title", type="string"), @OA\Property(property="summary", type="string"), @OA\Property(property="content", type="string"), @OA\Property(property="department_id", type="integer", nullable=true), @OA\Property(property="category_id", type="integer", nullable=true))), @OA\Response(response=201, description="Policy created")))
 * @OA\PathItem(path="/api/policies/due-for-review", @OA\Get(operationId="getPoliciesDueForReview", tags={"Policies"}, summary="List policies due for review in the next 30 days", description="Uses the same visibility rules as GET /api/policies. Returns published and review_due policies only. Admin and super-admin see all; other roles see their own and, for a sponsor, their department's.", @OA\Parameter(name="per_page", in="query", required=false, description="Page size", @OA\Schema(type="integer", default=15)), @OA\Response(response=200, description="Paginated policies due for review")))
 * @OA\PathItem(path="/api/policies/eligible-sponsors", @OA\Get(operationId="getPoliciesEligibleSponsors", tags={"Policies"}, summary="List users eligible to be assigned as policy sponsors", @OA\Response(response=200, description="Eligible policy sponsors")))
 * @OA\PathItem(path="/api/policies/{policy}/start-review", parameters={@OA\Parameter(name="policy", in="path", required=true, description="Policy UUID", @OA\Schema(type="string", format="uuid"))}, @OA\Post(operationId="postPoliciesByPolicyStartReview", tags={"Policies"}, summary="Start a scheduled review or early update as a new draft version; the published version remains live", @OA\RequestBody(required=true, @OA\JsonContent(required={"review_type"}, @OA\Property(property="review_type", type="string", enum={"scheduled_review","early_update"}))), @OA\Response(response=201, description="New review draft prefilled from the current published version")))
 * @OA\PathItem(path="/api/policies/{policy}/review-draft", parameters={@OA\Parameter(name="policy", in="path", required=true, description="Policy UUID", @OA\Schema(type="string", format="uuid"))}, @OA\Put(operationId="putPoliciesByPolicyReviewDraft", tags={"Policies"}, summary="Edit the owner’s unpublished review version without changing the live policy", @OA\RequestBody(required=true, @OA\JsonContent(@OA\Property(property="title", type="string"), @OA\Property(property="summary", type="string", nullable=true), @OA\Property(property="content", type="string", nullable=true))), @OA\Response(response=200, description="Updated editable review version")))
 * @OA\PathItem(path="/api/policies/{policy}", parameters={@OA\Parameter(name="policy", in="path", required=true, description="Policy UUID", @OA\Schema(type="string", format="uuid"))}, @OA\Get(operationId="getPoliciesByPolicy", tags={"Policies"}, summary="Get a policy", @OA\Response(response=200, description="Policy details")), @OA\Put(operationId="putPoliciesByPolicy", tags={"Policies"}, summary="Update a draft or revision-requested policy", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="title", type="string"), @OA\Property(property="summary", type="string"), @OA\Property(property="content", type="string"), @OA\Property(property="department_id", type="integer"), @OA\Property(property="category_id", type="integer"))), @OA\Response(response=200, description="Policy updated")), @OA\Delete(operationId="deletePoliciesByPolicy", tags={"Policies"}, summary="Delete an editable policy", @OA\Response(response=204, description="Policy deleted")))
 * @OA\PathItem(path="/api/policies/{policy}/submit", parameters={@OA\Parameter(name="policy", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Post(operationId="postPoliciesByPolicySubmit", tags={"Policies"}, summary="Submit a new or revised policy version, including a published-policy review draft, and assign a sponsor", @OA\RequestBody(required=true, @OA\JsonContent(required={"sponsor_id"}, @OA\Property(property="sponsor_id", type="integer", description="User ID of a user with the sponsor role"))), @OA\Response(response=200, description="Version submitted to its assigned sponsor; an existing published version remains live until approval")))
 * @OA\PathItem(path="/api/policies/{policy}/approve", parameters={@OA\Parameter(name="policy", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Post(operationId="postPoliciesByPolicyApprove", tags={"Policies"}, summary="Approve at the current stage; a single Assurance approval settles that stage, Management requires max(2, floor(75% of group members)) distinct votes (one-member group: one vote)", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="comments", type="string"))), @OA\Response(response=200, description="Vote recorded; group-stage policies remain under review until the approval threshold is reached; Management approval publishes the policy")))
 * @OA\PathItem(path="/api/policies/{policy}/request-revision", parameters={@OA\Parameter(name="policy", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Post(operationId="postPoliciesByPolicyRequestRevision", tags={"Policies"}, summary="Submit one consolidated revision request for the current review stage and policy version", @OA\RequestBody(required=true, @OA\JsonContent(required={"comments"}, @OA\Property(property="comments", type="string"))), @OA\Response(response=200, description="Revision requested; the opportunity resets when the owner submits a new policy version")))
 * @OA\PathItem(path="/api/policies/{policy}/reject", parameters={@OA\Parameter(name="policy", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Post(operationId="postPoliciesByPolicyReject", tags={"Policies"}, summary="Cast a rejection; a single Assurance rejection rejects the policy, Management requires max(2, floor(75% of group members)) distinct votes", @OA\RequestBody(required=true, @OA\JsonContent(required={"comments"}, @OA\Property(property="comments", type="string"))), @OA\Response(response=200, description="Rejection vote recorded; the policy is rejected only when the stage rejection threshold is reached")))
 * @OA\PathItem(path="/api/policies/{policy}/publish", parameters={@OA\Parameter(name="policy", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Post(operationId="postPoliciesByPolicyPublish", tags={"Policies"}, summary="Publish an already-approved policy (management approval publishes automatically)", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="effective_date", type="string", format="date"), @OA\Property(property="review_date", type="string", format="date"))), @OA\Response(response=200, description="Policy published")))
 * @OA\PathItem(path="/api/policies/{policy}/archive", parameters={@OA\Parameter(name="policy", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Post(operationId="postPoliciesByPolicyArchive", tags={"Policies"}, summary="Archive an eligible policy", @OA\Response(response=200, description="Policy archived")))
 * @OA\PathItem(path="/api/policies/{policy}/history", parameters={@OA\Parameter(name="policy", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Get(operationId="getPoliciesByPolicyHistory", tags={"Policies"}, summary="Get policy versions and audit history", @OA\Response(response=200, description="Policy history")))
 * @OA\PathItem(path="/api/policies/{policy}/attachments", parameters={@OA\Parameter(name="policy", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Post(operationId="postPoliciesByPolicyAttachments", tags={"Policies"}, summary="Upload a PDF or Word attachment (multipart/form-data)", @OA\RequestBody(required=true, @OA\MediaType(mediaType="multipart/form-data", @OA\Schema(required={"file"}, @OA\Property(property="file", type="string", format="binary")))), @OA\Response(response=201, description="Attachment created")))
 * @OA\PathItem(path="/api/policies/{policy}/attachments/{attachment}/download", parameters={@OA\Parameter(name="policy", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\Parameter(name="attachment", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getPoliciesByPolicyAttachmentsByAttachmentDownload", tags={"Policies"}, summary="Download a policy attachment", @OA\Response(response=200, description="Attachment file")))
 *
 * @OA\PathItem(path="/api/notifications", @OA\Get(operationId="getNotifications", tags={"Notifications"}, summary="List the authenticated user's notifications; supports unread and per_page filters", @OA\Parameter(name="unread", in="query", required=false, @OA\Schema(type="boolean")), @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=15, maximum=100)), @OA\Response(response=200, description="Paginated notifications and unread count")))
 * @OA\PathItem(path="/api/notifications/unread-count", @OA\Get(operationId="getNotificationsUnreadCount", tags={"Notifications"}, summary="Get the authenticated user's unread notification count", @OA\Response(response=200, description="Unread count")))
 * @OA\PathItem(path="/api/notifications/read-all", @OA\Patch(operationId="patchNotificationsReadAll", tags={"Notifications"}, summary="Mark all of the authenticated user's notifications as read", @OA\Response(response=200, description="Notifications marked as read")))
 * @OA\PathItem(path="/api/notifications/{id}/read", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Patch(operationId="patchNotificationsByIdRead", tags={"Notifications"}, summary="Mark one of the authenticated user's notifications as read", @OA\Response(response=200, description="Notification marked as read"), @OA\Response(response=404, description="Notification not found")))
 */
class ApiDocumentation
{
}
