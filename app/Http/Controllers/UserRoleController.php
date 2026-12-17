<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserRoleResource;
use App\Models\UserRole;
use Illuminate\Http\Request;

class UserRoleController extends Controller
{
    public function index()
    {
        return UserRoleResource::collection(UserRole::orderBy('name')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:user_roles,name',
            'is_admin' => 'required|boolean',
        ]);

        $role = UserRole::create($validated);

        return (new UserRoleResource($role))->response()->setStatusCode(201);
    }

    public function show($userRoleID)
    {
        $userRole = UserRole::find($userRoleID);

        if (!$userRole) {
            return response()->json(['message' => 'User role not found'], 404);
        }

        return new UserRoleResource($userRole);
    }

    public function update(Request $request, $userRoleID)
    {
        $userRole = UserRole::findOrFail($userRoleID);

        if ($userRole->isSystem()) {
            return response()->json([
                'message' => 'System roles used by the approval workflow cannot be renamed or changed.',
            ], 422);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|unique:user_roles,name,' . $userRoleID,
            'is_admin' => 'sometimes|required|boolean',
        ]);

        if (isset($validated['name']) && in_array($validated['name'], UserRole::SYSTEM_ROLES, true)) {
            return response()->json(['message' => 'That role name is reserved for a system role.'], 422);
        }

        $userRole->update($validated);

        return new UserRoleResource($userRole);
    }

    public function destroy($userRoleID)
    {
        $userRole = UserRole::findOrFail($userRoleID);

        if ($userRole->isSystem()) {
            return response()->json([
                'message' => 'System roles used by the approval workflow cannot be deleted.',
            ], 422);
        }

        if ($userRole->users()->exists()) {
            return response()->json([
                'message' => 'Role cannot be deleted while users are assigned to it.',
            ], 409);
        }

        $userRole->delete();

        return response()->json(null, 204);
    }
}
