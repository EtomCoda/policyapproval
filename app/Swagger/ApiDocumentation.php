<?php

namespace App\Swagger;

/**
 * @OA\OpenApi(
 *     security={{"sanctum":{}}}
 * )
 * @OA\Info(
 *     title="LBS Support Platform API",
 *     version="1.0.0",
 *     description="API reference for authentication, tickets, policies, incidents, document room requests, and administration. Protected operations use a Laravel Sanctum bearer token."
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
 * @OA\PathItem(
 *     path="/api/tickets/guest",
 *     @OA\Post(operationId="postOperation005", *         tags={"Tickets"},
 *         summary="Create a ticket as a guest",
 *         security={},
 *         @OA\RequestBody(required=true, @OA\JsonContent(required={"guest_name","guest_email","title","content","category_id","department_id","priority_id","status_id"}, @OA\Property(property="guest_name", type="string"), @OA\Property(property="guest_email", type="string", format="email"), @OA\Property(property="title", type="string"), @OA\Property(property="content", type="string"), @OA\Property(property="category_id", type="integer"), @OA\Property(property="sub_categories", type="array", @OA\Items(type="integer")), @OA\Property(property="department_id", type="integer"), @OA\Property(property="priority_id", type="integer"), @OA\Property(property="status_id", type="integer"), @OA\Property(property="location_id", type="integer"))),
 *         @OA\Response(response=201, description="Ticket created"),
 *         @OA\Response(response=422, description="Validation error")
 *     )
 * )
 * @OA\PathItem(
 *     path="/api/tickets",
 *     @OA\Post(operationId="postOperation006", *         tags={"Tickets"},
 *         summary="Create a ticket for the authenticated user",
 *         @OA\RequestBody(required=true, @OA\JsonContent(required={"title","content","category_id","department_id","priority_id","status_id"}, @OA\Property(property="title", type="string"), @OA\Property(property="content", type="string"), @OA\Property(property="category_id", type="integer"), @OA\Property(property="sub_categories", type="array", @OA\Items(type="integer")), @OA\Property(property="department_id", type="integer"), @OA\Property(property="priority_id", type="integer"), @OA\Property(property="status_id", type="integer"), @OA\Property(property="location_id", type="integer"))),
 *         @OA\Response(response=201, description="Ticket created"),
 *         @OA\Response(response=422, description="Validation error")
 *     )
 * )
 * @OA\PathItem(
 *     path="/api/tickets/{id}",
 *     parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation007", tags={"Tickets"}, summary="Get a ticket", @OA\Response(response=200, description="Ticket details"), @OA\Response(response=404, description="Ticket not found")),
 *     @OA\Put(operationId="putOperation001", tags={"Tickets"}, summary="Update ticket content or attachment", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="content", type="string"))), @OA\Response(response=200, description="Ticket updated")),
 *     @OA\Delete(operationId="deleteOperation001", tags={"Tickets"}, summary="Delete a ticket", @OA\Response(response=200, description="Ticket deleted"))
 * )
 * @OA\PathItem(
 *     path="/api/tickets/user/{id}",
 *     parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation008", tags={"Tickets"}, summary="List tickets for a user", @OA\Response(response=200, description="Tickets for the user"))
 * )
 * @OA\PathItem(
 *     path="/api/tickets/department/{id}",
 *     parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation009", tags={"Tickets"}, summary="List tickets for a department", @OA\Response(response=200, description="Tickets for the department"))
 * )
 * @OA\PathItem(
 *     path="/api/tickets/status/{id}",
 *     parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation010", tags={"Tickets"}, summary="List tickets by status", @OA\Response(response=200, description="Tickets with the requested status")),
 *     @OA\Put(operationId="putOperation002", tags={"Tickets"}, summary="Change a ticket's status", @OA\RequestBody(required=true, @OA\JsonContent(required={"status_id"}, @OA\Property(property="status_id", type="integer"))), @OA\Response(response=200, description="Status updated"))
 * )
 * @OA\PathItem(
 *     path="/api/tickets/adminname/{id}",
 *     parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation011", tags={"Tickets"}, summary="Get the assigned administrator's name", @OA\Response(response=200, description="Assigned administrator name"))
 * )
 * @OA\PathItem(
 *     path="/api/tickets/admin/{adminId}",
 *     parameters={@OA\Parameter(name="adminId", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation012", tags={"Tickets"}, summary="List tickets assigned to an administrator", @OA\Response(response=200, description="Assigned tickets"))
 * )
 * @OA\PathItem(
 *     path="/api/tickets/reassign/{id}",
 *     parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Put(operationId="putOperation003", tags={"Tickets"}, summary="Reassign a ticket", @OA\RequestBody(required=true, @OA\JsonContent(required={"assigned_admin_id"}, @OA\Property(property="assigned_admin_id", type="integer"))), @OA\Response(response=200, description="Ticket reassigned"))
 * )
 * @OA\PathItem(
 *     path="/api/ticket/all",
 *     @OA\Delete(operationId="deleteOperation002", tags={"Tickets"}, summary="Delete all tickets (super-admin only)", @OA\Response(response=200, description="All tickets deleted"))
 * )
 *
 * @OA\PathItem(
 *     path="/api/responses",
 *     @OA\Post(operationId="postOperation007", tags={"Responses"}, summary="Add a response to a ticket", @OA\RequestBody(required=true, @OA\JsonContent(required={"ticket_id","content"}, @OA\Property(property="ticket_id", type="integer"), @OA\Property(property="content", type="string"))), @OA\Response(response=201, description="Response created"))
 * )
 * @OA\PathItem(
 *     path="/api/responses/{id}",
 *     parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation013", tags={"Responses"}, summary="Get a response", @OA\Response(response=200, description="Response details")),
 *     @OA\Put(operationId="putOperation004", tags={"Responses"}, summary="Update a response", @OA\RequestBody(required=true, @OA\JsonContent(required={"content"}, @OA\Property(property="content", type="string"))), @OA\Response(response=200, description="Response updated")),
 *     @OA\Delete(operationId="deleteOperation003", tags={"Responses"}, summary="Delete a response", @OA\Response(response=200, description="Response deleted"))
 * )
 * @OA\PathItem(
 *     path="/api/responses/ticket/{id}",
 *     parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation014", tags={"Responses"}, summary="List responses for a ticket", @OA\Response(response=200, description="Ticket responses"))
 * )
 * @OA\PathItem(
 *     path="/api/responses/respondername/{id}",
 *     parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation015", tags={"Responses"}, summary="Get the responder's name", @OA\Response(response=200, description="Responder name"))
 * )
 * @OA\PathItem(
 *     path="/api/response/all",
 *     @OA\Delete(operationId="deleteOperation004", tags={"Responses"}, summary="Delete all responses (super-admin only)", @OA\Response(response=200, description="All responses deleted"))
 * )
 *
 * @OA\PathItem(
 *     path="/api/categories",
 *     @OA\Get(operationId="listCategories", tags={"Categories"}, summary="List all categories", security={}, @OA\Response(response=200, description="Categories with department, parent, creator, children, and assigned users")),
 *     @OA\Post(operationId="postOperation008", tags={"Categories"}, summary="Create a category", @OA\RequestBody(required=true, @OA\JsonContent(required={"department_id","category_name"}, @OA\Property(property="department_id", type="integer"), @OA\Property(property="parent_category_id", type="integer", nullable=true), @OA\Property(property="category_name", type="string"), @OA\Property(property="category_description", type="string"), @OA\Property(property="user_ids", type="array", @OA\Items(type="integer")))), @OA\Response(response=201, description="Category created"))
 * )
 * @OA\PathItem(
 *     path="/api/categories/department/{departmentId}",
 *     parameters={@OA\Parameter(name="departmentId", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation016", tags={"Categories"}, summary="List top-level categories for a department", security={}, @OA\Response(response=200, description="Department categories"))
 * )
 * @OA\PathItem(
 *     path="/api/categories/parent/{parentId}",
 *     parameters={@OA\Parameter(name="parentId", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation017", tags={"Categories"}, summary="List child categories", security={}, @OA\Response(response=200, description="Child categories"))
 * )
 * @OA\PathItem(
 *     path="/api/categories/parent/{parentId}/department/{departmentId}",
 *     parameters={@OA\Parameter(name="parentId", in="path", required=true, @OA\Schema(type="integer")), @OA\Parameter(name="departmentId", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Get(operationId="getOperation018", tags={"Categories"}, summary="List child categories for a department", security={}, @OA\Response(response=200, description="Matching categories"))
 * )
 * @OA\PathItem(
 *     path="/api/categories/{id}",
 *     parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))},
 *     @OA\Put(operationId="putOperation005", tags={"Categories"}, summary="Update a category", @OA\RequestBody(required=true, @OA\JsonContent(required={"department_id","category_name"}, @OA\Property(property="department_id", type="integer"), @OA\Property(property="category_name", type="string"), @OA\Property(property="category_description", type="string"))), @OA\Response(response=200, description="Category updated")),
 *     @OA\Patch(operationId="patchCategory", tags={"Categories"}, summary="Partially update a category", @OA\RequestBody(required=true, @OA\JsonContent(required={"department_id","category_name"}, @OA\Property(property="department_id", type="integer"), @OA\Property(property="category_name", type="string"), @OA\Property(property="category_description", type="string"))), @OA\Response(response=200, description="Category updated"))
 * )
 *
 * @OA\PathItem(path="/api/departments", @OA\Post(operationId="postDepartments", tags={"Departments"}, summary="Create a department", @OA\RequestBody(required=true, @OA\JsonContent(required={"name"}, @OA\Property(property="name", type="string"), @OA\Property(property="hod_id", type="array", @OA\Items(type="integer")), @OA\Property(property="icon", type="string"))), @OA\Response(response=201, description="Department created")))
 * @OA\PathItem(path="/api/departments/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getDepartmentsById", tags={"Departments"}, summary="Get a department", security={}, @OA\Response(response=200, description="Department details")), @OA\Put(operationId="putDepartmentsById", tags={"Departments"}, summary="Update a department", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"))), @OA\Response(response=200, description="Department updated")), @OA\Patch(operationId="patchDepartmentsById", tags={"Departments"}, summary="Partially update a department", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"))), @OA\Response(response=200, description="Department updated")), @OA\Delete(operationId="deleteDepartmentsById", tags={"Departments"}, summary="Delete a department", @OA\Response(response=200, description="Department deleted")))
 *
 * @OA\PathItem(path="/api/statuses", @OA\Post(operationId="postStatuses", tags={"Statuses"}, summary="Create a ticket status", @OA\RequestBody(required=true, @OA\JsonContent(required={"name"}, @OA\Property(property="name", type="string"))), @OA\Response(response=201, description="Status created")))
 * @OA\PathItem(path="/api/statuses/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getStatusesById", tags={"Statuses"}, summary="Get a ticket status", security={}, @OA\Response(response=200, description="Status details")), @OA\Put(operationId="putStatusesById", tags={"Statuses"}, summary="Update a ticket status", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"))), @OA\Response(response=200, description="Status updated")), @OA\Patch(operationId="patchStatusesById", tags={"Statuses"}, summary="Partially update a ticket status", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"))), @OA\Response(response=200, description="Status updated")), @OA\Delete(operationId="deleteStatusesById", tags={"Statuses"}, summary="Delete a ticket status", @OA\Response(response=200, description="Status deleted")))
 *
 * @OA\PathItem(path="/api/priorities", @OA\Get(operationId="getPriorities", tags={"Priorities"}, summary="List ticket priorities", security={}, @OA\Response(response=200, description="Available priorities")), @OA\Post(operationId="postPriorities", tags={"Priorities"}, summary="Create a priority", @OA\RequestBody(required=true, @OA\JsonContent(required={"name","weight","max_response_time"}, @OA\Property(property="name", type="string"), @OA\Property(property="weight", type="integer"), @OA\Property(property="max_response_time", type="integer"))), @OA\Response(response=201, description="Priority created")))
 * @OA\PathItem(path="/api/priorities/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getPrioritiesById", tags={"Priorities"}, summary="Get a priority", security={}, @OA\Response(response=200, description="Priority details")), @OA\Put(operationId="putPrioritiesById", tags={"Priorities"}, summary="Update a priority", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"), @OA\Property(property="weight", type="integer"), @OA\Property(property="max_response_time", type="integer"))), @OA\Response(response=200, description="Priority updated")), @OA\Patch(operationId="patchPrioritiesById", tags={"Priorities"}, summary="Partially update a priority", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"), @OA\Property(property="weight", type="integer"), @OA\Property(property="max_response_time", type="integer"))), @OA\Response(response=200, description="Priority updated")), @OA\Delete(operationId="deletePrioritiesById", tags={"Priorities"}, summary="Delete a priority", @OA\Response(response=200, description="Priority deleted")))
 *
 * @OA\PathItem(path="/api/locations", @OA\Get(operationId="getLocations", tags={"Locations"}, summary="List locations", security={}, @OA\Response(response=200, description="Locations")), @OA\Post(operationId="postLocations", tags={"Locations"}, summary="Create a location", @OA\RequestBody(required=true, @OA\JsonContent(required={"name","status"}, @OA\Property(property="parent_location_id", type="integer", nullable=true), @OA\Property(property="name", type="string"), @OA\Property(property="description", type="string"), @OA\Property(property="status", type="string", enum={"active","inactive"}))), @OA\Response(response=201, description="Location created")))
 * @OA\PathItem(path="/api/locations/parent/{parentId}", parameters={@OA\Parameter(name="parentId", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getLocationsParentByParentId", tags={"Locations"}, summary="List child locations", security={}, @OA\Response(response=200, description="Child locations")))
 * @OA\PathItem(path="/api/locations/trace/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getLocationsTraceById", tags={"Locations"}, summary="Get a location's ancestor chain", security={}, @OA\Response(response=200, description="Location hierarchy")))
 * @OA\PathItem(path="/api/locations/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getLocationsById", tags={"Locations"}, summary="Get a location", security={}, @OA\Response(response=200, description="Location details")), @OA\Put(operationId="putLocationsById", tags={"Locations"}, summary="Update a location", @OA\RequestBody(required=true, @OA\JsonContent(required={"name","status"}, @OA\Property(property="name", type="string"), @OA\Property(property="description", type="string"), @OA\Property(property="status", type="string", enum={"active","inactive"}))), @OA\Response(response=200, description="Location updated")), @OA\Patch(operationId="patchLocationsById", tags={"Locations"}, summary="Partially update a location", @OA\RequestBody(required=true, @OA\JsonContent(required={"name","status"}, @OA\Property(property="name", type="string"), @OA\Property(property="description", type="string"), @OA\Property(property="status", type="string", enum={"active","inactive"}))), @OA\Response(response=200, description="Location updated")), @OA\Delete(operationId="deleteLocationsById", tags={"Locations"}, summary="Delete a location", @OA\Response(response=200, description="Location deleted")))
 *
 * @OA\PathItem(path="/api/faqs", @OA\Get(operationId="getFaqs", tags={"FAQs"}, summary="List FAQs", security={}, @OA\Response(response=200, description="FAQs")), @OA\Post(operationId="postFaqs", tags={"FAQs"}, summary="Create an FAQ (super-admin only)", @OA\RequestBody(required=true, @OA\JsonContent(required={"category_id","question","response"}, @OA\Property(property="category_id", type="integer"), @OA\Property(property="question", type="string"), @OA\Property(property="response", type="string"))), @OA\Response(response=201, description="FAQ created")))
 * @OA\PathItem(path="/api/faqs/categories/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getFaqsCategoriesById", tags={"FAQs"}, summary="List FAQs by category", security={}, @OA\Response(response=200, description="FAQs for the category")))
 * @OA\PathItem(path="/api/faqs/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getFaqsById", tags={"FAQs"}, summary="Get an FAQ", security={}, @OA\Response(response=200, description="FAQ details")), @OA\Put(operationId="putFaqsById", tags={"FAQs"}, summary="Update an FAQ (super-admin only)", @OA\RequestBody(required=true, @OA\JsonContent(required={"category_id","question","response"}, @OA\Property(property="category_id", type="integer"), @OA\Property(property="question", type="string"), @OA\Property(property="response", type="string"))), @OA\Response(response=200, description="FAQ updated")), @OA\Patch(operationId="patchFaqsById", tags={"FAQs"}, summary="Partially update an FAQ (super-admin only)", @OA\RequestBody(required=true, @OA\JsonContent(required={"category_id","question","response"}, @OA\Property(property="category_id", type="integer"), @OA\Property(property="question", type="string"), @OA\Property(property="response", type="string"))), @OA\Response(response=200, description="FAQ updated")), @OA\Delete(operationId="deleteFaqsById", tags={"FAQs"}, summary="Delete an FAQ (super-admin only)", @OA\Response(response=200, description="FAQ deleted")))
 *
 * @OA\PathItem(path="/api/users/profile", @OA\Get(operationId="getUsersProfile", tags={"Users"}, summary="Get the authenticated user's profile", @OA\Response(response=200, description="User profile")), @OA\Put(operationId="putUsersProfile", tags={"Users"}, summary="Update the authenticated user's profile", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"))), @OA\Response(response=200, description="Profile updated")))
 * @OA\PathItem(path="/api/users/department/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getUsersDepartmentById", tags={"Users"}, summary="List users in a department", @OA\Response(response=200, description="Department users")))
 * @OA\PathItem(path="/api/users/roles", @OA\Get(operationId="getUsersRoles", tags={"User roles"}, summary="List user roles", @OA\Response(response=200, description="User roles")), @OA\Post(operationId="postUsersRoles", tags={"User roles"}, summary="Create a user role", @OA\RequestBody(required=true, @OA\JsonContent(required={"name","is_admin"}, @OA\Property(property="name", type="string"), @OA\Property(property="is_admin", type="boolean"))), @OA\Response(response=201, description="Role created")))
 * @OA\PathItem(path="/api/users/roles/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getUsersRolesById", tags={"User roles"}, summary="Get a user role", @OA\Response(response=200, description="Role details")), @OA\Put(operationId="putUsersRolesById", tags={"User roles"}, summary="Update a user role", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"), @OA\Property(property="is_admin", type="boolean"))), @OA\Response(response=200, description="Role updated")), @OA\Delete(operationId="deleteUsersRolesById", tags={"User roles"}, summary="Delete a user role", @OA\Response(response=200, description="Role deleted")))
 * @OA\PathItem(path="/api/users", @OA\Get(operationId="getUsers", tags={"Users"}, summary="List users (executive, admin, or super-admin)", @OA\Response(response=200, description="Users")), @OA\Post(operationId="postUsers", tags={"Users"}, summary="Create a user", @OA\RequestBody(required=true, @OA\JsonContent(required={"name","email"}, @OA\Property(property="name", type="string"), @OA\Property(property="email", type="string", format="email"), @OA\Property(property="password", type="string", format="password"), @OA\Property(property="department_id", type="integer"), @OA\Property(property="user_role_id", type="integer"))), @OA\Response(response=201, description="User created")))
 * @OA\PathItem(path="/api/users/{user}", parameters={@OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getUsersByUser", tags={"Users"}, summary="Get a user", @OA\Response(response=200, description="User details")), @OA\Put(operationId="putUsersByUser", tags={"Users"}, summary="Update a user", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"), @OA\Property(property="email", type="string", format="email"), @OA\Property(property="department_id", type="integer"), @OA\Property(property="user_role_id", type="integer"))), @OA\Response(response=200, description="User updated")), @OA\Patch(operationId="patchUsersByUser", tags={"Users"}, summary="Partially update a user", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="name", type="string"), @OA\Property(property="email", type="string", format="email"), @OA\Property(property="department_id", type="integer"), @OA\Property(property="user_role_id", type="integer"))), @OA\Response(response=200, description="User updated")), @OA\Delete(operationId="deleteUsersByUser", tags={"Users"}, summary="Delete a user", @OA\Response(response=201, description="User deleted")))
 * @OA\PathItem(path="/api/user", @OA\Get(operationId="getUser", tags={"Users"}, summary="Get the authenticated user", @OA\Response(response=200, description="Authenticated user")))
 *
 * @OA\PathItem(path="/api/docroom/statuses", @OA\Get(operationId="getDocroomStatuses", tags={"Document Room"}, summary="List document room statuses", security={}, @OA\Response(response=200, description="Document room statuses")))
 * @OA\PathItem(path="/api/docroom/requests/guest", @OA\Post(operationId="postDocroomRequestsGuest", tags={"Document Room"}, summary="Create a document room request as a guest", security={}, @OA\RequestBody(required=true, @OA\JsonContent(required={"requester_name","requester_email","programme_title","purpose","job_types","total_pages","total_copies","paper_type","paper_output","consent"}, @OA\Property(property="requester_name", type="string"), @OA\Property(property="requester_email", type="string", format="email"), @OA\Property(property="programme_title", type="string"), @OA\Property(property="department_id", type="integer"), @OA\Property(property="purpose", type="string", enum={"Official","Personal"}), @OA\Property(property="job_types", type="array", @OA\Items(type="string")), @OA\Property(property="total_pages", type="integer", minimum=1), @OA\Property(property="total_copies", type="integer", minimum=1), @OA\Property(property="paper_type", type="string"), @OA\Property(property="paper_output", type="array", @OA\Items(type="string")), @OA\Property(property="pickup_preference", type="string"), @OA\Property(property="remark", type="string"), @OA\Property(property="consent", type="boolean"))), @OA\Response(response=201, description="Request created")))
 * @OA\PathItem(path="/api/docroom/requests", @OA\Get(operationId="getDocroomRequests", tags={"Document Room"}, summary="List document room requests visible to the user", @OA\Response(response=200, description="Requests")), @OA\Post(operationId="postDocroomRequests", tags={"Document Room"}, summary="Create a document room request", @OA\RequestBody(required=true, @OA\JsonContent(required={"requester_name","requester_email","programme_title","purpose","job_types","total_pages","total_copies","paper_type","paper_output","consent"}, @OA\Property(property="requester_name", type="string"), @OA\Property(property="requester_email", type="string", format="email"), @OA\Property(property="programme_title", type="string"), @OA\Property(property="department_id", type="integer"), @OA\Property(property="purpose", type="string", enum={"Official","Personal"}), @OA\Property(property="job_types", type="array", @OA\Items(type="string")), @OA\Property(property="total_pages", type="integer"), @OA\Property(property="total_copies", type="integer"), @OA\Property(property="paper_type", type="string"), @OA\Property(property="paper_output", type="array", @OA\Items(type="string")), @OA\Property(property="consent", type="boolean"))), @OA\Response(response=201, description="Request created")))
 * @OA\PathItem(path="/api/docroom/requests/{uuid}", parameters={@OA\Parameter(name="uuid", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Get(operationId="getDocroomRequestsByUuid", tags={"Document Room"}, summary="Get a document room request", @OA\Response(response=200, description="Request details")), @OA\Delete(operationId="deleteDocroomRequestsByUuid", tags={"Document Room"}, summary="Delete a document room request (super-admin only)", @OA\Response(response=200, description="Request deleted")))
 * @OA\PathItem(path="/api/docroom/requests/user/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getDocroomRequestsUserById", tags={"Document Room"}, summary="List requests by user", @OA\Response(response=200, description="User requests")))
 * @OA\PathItem(path="/api/docroom/requests/department/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getDocroomRequestsDepartmentById", tags={"Document Room"}, summary="List requests by department", @OA\Response(response=200, description="Department requests")))
 * @OA\PathItem(path="/api/docroom/requests/status/{uuid}", parameters={@OA\Parameter(name="uuid", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Put(operationId="putDocroomRequestsStatusByUuid", tags={"Document Room"}, summary="Update a request status (docroom staff, admin, or super-admin)", @OA\RequestBody(required=true, @OA\JsonContent(required={"status_id"}, @OA\Property(property="status_id", type="integer"))), @OA\Response(response=200, description="Status updated")))
 * @OA\PathItem(path="/api/docroom/requests/assign/{uuid}", parameters={@OA\Parameter(name="uuid", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Put(operationId="putDocroomRequestsAssignByUuid", tags={"Document Room"}, summary="Assign a request to staff (docroom staff, admin, or super-admin)", @OA\RequestBody(required=true, @OA\JsonContent(required={"assigned_staff_id"}, @OA\Property(property="assigned_staff_id", type="integer"))), @OA\Response(response=200, description="Request assigned")))
 * @OA\PathItem(path="/api/docroom/attachments/{id}/download", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getDocroomAttachmentsByIdDownload", tags={"Document Room"}, summary="Download a document room attachment", @OA\Response(response=200, description="Attachment file")))
 *
 * @OA\PathItem(path="/api/policies", @OA\Get(operationId="getPolicies", tags={"Policies"}, summary="List visible policies; supports status, department_id, search, and per_page query filters", @OA\Response(response=200, description="Paginated policy list")), @OA\Post(operationId="postPolicies", tags={"Policies"}, summary="Create a draft policy", @OA\RequestBody(required=true, @OA\JsonContent(required={"title"}, @OA\Property(property="title", type="string"), @OA\Property(property="summary", type="string"), @OA\Property(property="content", type="string"), @OA\Property(property="department_id", type="integer", nullable=true), @OA\Property(property="category_id", type="integer", nullable=true))), @OA\Response(response=201, description="Policy created")))
 * @OA\PathItem(path="/api/policies/due-for-review", @OA\Get(operationId="getPoliciesDueForReview", tags={"Policies"}, summary="List policies due for review", @OA\Response(response=200, description="Paginated policies due for review")))
 * @OA\PathItem(path="/api/policies/eligible-sponsors", @OA\Get(operationId="getPoliciesEligibleSponsors", tags={"Policies"}, summary="List users eligible to be assigned as policy sponsors", @OA\Response(response=200, description="Eligible policy sponsors")))
 * @OA\PathItem(path="/api/policies/{policy}/start-review", parameters={@OA\Parameter(name="policy", in="path", required=true, description="Policy UUID", @OA\Schema(type="string", format="uuid"))}, @OA\Post(operationId="postPoliciesByPolicyStartReview", tags={"Policies"}, summary="Start a scheduled review or early update as a new draft version; the published version remains live", @OA\RequestBody(required=true, @OA\JsonContent(required={"review_type"}, @OA\Property(property="review_type", type="string", enum={"scheduled_review","early_update"}))), @OA\Response(response=201, description="New review draft prefilled from the current published version")))
 * @OA\PathItem(path="/api/policies/{policy}/review-draft", parameters={@OA\Parameter(name="policy", in="path", required=true, description="Policy UUID", @OA\Schema(type="string", format="uuid"))}, @OA\Put(operationId="putPoliciesByPolicyReviewDraft", tags={"Policies"}, summary="Edit the owner’s unpublished review version without changing the live policy", @OA\RequestBody(required=true, @OA\JsonContent(@OA\Property(property="title", type="string"), @OA\Property(property="summary", type="string", nullable=true), @OA\Property(property="content", type="string", nullable=true))), @OA\Response(response=200, description="Updated editable review version")))
 * @OA\PathItem(path="/api/policies/{policy}", parameters={@OA\Parameter(name="policy", in="path", required=true, description="Policy UUID", @OA\Schema(type="string", format="uuid"))}, @OA\Get(operationId="getPoliciesByPolicy", tags={"Policies"}, summary="Get a policy", @OA\Response(response=200, description="Policy details")), @OA\Put(operationId="putPoliciesByPolicy", tags={"Policies"}, summary="Update a draft or revision-requested policy", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="title", type="string"), @OA\Property(property="summary", type="string"), @OA\Property(property="content", type="string"), @OA\Property(property="department_id", type="integer"), @OA\Property(property="category_id", type="integer"))), @OA\Response(response=200, description="Policy updated")), @OA\Delete(operationId="deletePoliciesByPolicy", tags={"Policies"}, summary="Delete an editable policy", @OA\Response(response=204, description="Policy deleted")))
 * @OA\PathItem(path="/api/policies/{policy}/submit", parameters={@OA\Parameter(name="policy", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Post(operationId="postPoliciesByPolicySubmit", tags={"Policies"}, summary="Submit a new or revised policy version, including a published-policy review draft, and assign an eligible sponsor", @OA\RequestBody(required=true, @OA\JsonContent(required={"sponsor_id"}, @OA\Property(property="sponsor_id", type="integer", description="User ID from the Eligible Sponsors policy group"))), @OA\Response(response=200, description="Version submitted to its assigned sponsor; an existing published version remains live until approval")))
 * @OA\PathItem(path="/api/policies/{policy}/approve", parameters={@OA\Parameter(name="policy", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Post(operationId="postPoliciesByPolicyApprove", tags={"Policies"}, summary="Approve at the current stage; Assurance and Management require max(2, floor(75% of group members)) distinct votes, while a one-member group requires one vote", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="comments", type="string"))), @OA\Response(response=200, description="Vote recorded; group-stage policies remain under review until the approval threshold is reached; Management approval publishes the policy")))
 * @OA\PathItem(path="/api/policies/{policy}/request-revision", parameters={@OA\Parameter(name="policy", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Post(operationId="postPoliciesByPolicyRequestRevision", tags={"Policies"}, summary="Submit one consolidated revision request for the current review stage and policy version", @OA\RequestBody(required=true, @OA\JsonContent(required={"comments"}, @OA\Property(property="comments", type="string"))), @OA\Response(response=200, description="Revision requested; the opportunity resets when the owner submits a new policy version")))
 * @OA\PathItem(path="/api/policies/{policy}/reject", parameters={@OA\Parameter(name="policy", in="path", required=true, @OA\Schema(type="string", format="uuid"))}, @OA\Post(operationId="postPoliciesByPolicyReject", tags={"Policies"}, summary="Cast a rejection vote; Assurance and Management require max(2, floor(75% of group members)) distinct votes", @OA\RequestBody(required=true, @OA\JsonContent(required={"comments"}, @OA\Property(property="comments", type="string"))), @OA\Response(response=200, description="Rejection vote recorded; the policy is rejected only when the stage rejection threshold is reached")))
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
 *
 * @OA\PathItem(path="/api/incidents", @OA\Get(operationId="getIncidents", tags={"Incidents"}, summary="List incidents (support, executive, admin, or super-admin)", @OA\Response(response=200, description="Incidents")), @OA\Post(operationId="postIncidents", tags={"Incidents"}, summary="Create an incident report", @OA\RequestBody(required=true, @OA\JsonContent(required={"department_id","incident_date","incident_time","incident_details","status"}, @OA\Property(property="department_id", type="integer"), @OA\Property(property="unit", type="string"), @OA\Property(property="location", type="string"), @OA\Property(property="incident_date", type="string", format="date"), @OA\Property(property="incident_time", type="string", example="09:30"), @OA\Property(property="incident_details", type="string"), @OA\Property(property="immediate_actions", type="string"), @OA\Property(property="outcome", type="string"), @OA\Property(property="recommendation", type="string"), @OA\Property(property="status", type="string", enum={"draft","submitted","reviewed","approved","rejected"}))), @OA\Response(response=201, description="Incident created")))
 * @OA\PathItem(path="/api/incidents/{incident}", parameters={@OA\Parameter(name="incident", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getIncidentsByIncident", tags={"Incidents"}, summary="Get an incident", @OA\Response(response=200, description="Incident details")), @OA\Put(operationId="putIncidentsByIncident", tags={"Incidents"}, summary="Update an incident", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="incident_details", type="string"), @OA\Property(property="status", type="string"))), @OA\Response(response=200, description="Incident updated")), @OA\Patch(operationId="patchIncidentsByIncident", tags={"Incidents"}, summary="Partially update an incident", @OA\RequestBody(@OA\JsonContent(@OA\Property(property="incident_details", type="string"), @OA\Property(property="status", type="string"))), @OA\Response(response=200, description="Incident updated")), @OA\Delete(operationId="deleteIncidentsByIncident", tags={"Incidents"}, summary="Delete an incident", @OA\Response(response=204, description="Incident deleted")))
 * @OA\PathItem(path="/api/incidents/{incident}/submit", parameters={@OA\Parameter(name="incident", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Post(operationId="postIncidentsByIncidentSubmit", tags={"Incidents"}, summary="Submit a draft incident", @OA\Response(response=200, description="Incident submitted")))
 * @OA\PathItem(path="/api/incidents/{incident}/approve", parameters={@OA\Parameter(name="incident", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Post(operationId="postIncidentsByIncidentApprove", tags={"Incidents"}, summary="Approve an incident", @OA\Response(response=200, description="Incident approved")))
 * @OA\PathItem(path="/api/incidents/{incident}/reject", parameters={@OA\Parameter(name="incident", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Post(operationId="postIncidentsByIncidentReject", tags={"Incidents"}, summary="Reject an incident", @OA\RequestBody(required=true, @OA\JsonContent(required={"rejection_reason"}, @OA\Property(property="rejection_reason", type="string"))), @OA\Response(response=200, description="Incident rejected")))
 * @OA\PathItem(path="/api/incidents/generate-report", @OA\Post(operationId="postIncidentsGenerateReport", tags={"Incidents"}, summary="Generate a CSV or PDF incident report", @OA\RequestBody(required=true, @OA\JsonContent(required={"incident_ids","format"}, @OA\Property(property="incident_ids", type="array", @OA\Items(type="integer")), @OA\Property(property="format", type="string", enum={"csv","pdf"}))), @OA\Response(response=200, description="Report file")))
 *
 * @OA\PathItem(path="/api/reports", @OA\Get(operationId="getReports", tags={"Reports"}, summary="Get the ticket report (executive, admin, or super-admin)", @OA\Response(response=200, description="Ticket report")))
 * @OA\PathItem(path="/api/reports/department/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getReportsDepartmentById", tags={"Reports"}, summary="Get the ticket report for a department", @OA\Response(response=200, description="Department ticket report")))
 * @OA\PathItem(path="/api/reports/admin/{id}", parameters={@OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"))}, @OA\Get(operationId="getReportsAdminById", tags={"Reports"}, summary="Get the ticket report for a support user", @OA\Response(response=200, description="Support-user ticket report")))
 * @OA\PathItem(path="/api/analysis/tickets", @OA\Get(operationId="getAnalysisTickets", tags={"Analysis"}, summary="Get ticket analytics (executive, admin, or super-admin)", @OA\Response(response=200, description="Ticket analytics")))
 * @OA\PathItem(path="/api/analysis/incidents", @OA\Get(operationId="getAnalysisIncidents", tags={"Analysis"}, summary="Get incident analytics (executive, admin, or super-admin)", @OA\Response(response=200, description="Incident analytics")))
 */
class ApiDocumentation
{
}
