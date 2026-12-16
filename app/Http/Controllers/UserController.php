<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
        $users = User::with(['userRole', 'department'])->get();
        return response()->json($users);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
        $validated = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users',
            'password' => 'sometimes|string|min:8',
            'department_id' => 'nullable|exists:departments,id',
            'user_role_id' => 'nullable|exists:user_roles,id',
        ]);

        $validated['password'] = isset($validated['password'])
    ? Hash::make($validated['password'])
    : Hash::make(Str::random(12));

        // Get user role id from input or default to 'user' role
        $validated['user_role_id'] = $validated['user_role_id'] ?? UserRole::where('name', 'user')->value('id');

        if ($this->isAdminRoleId($validated['user_role_id']) && !$request->user()->isSuperAdmin()) {
            return $this->superAdminOnly();
        }

        $user = User::create($validated);
        return response()->json($user, 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($userID)
    {
        //
        return response()->json(User::with(['userRole', 'department'])->findOrFail($userID));
    }

	public function getByDepartment($department)
    {
        // Retrieve all responses for the given request ID
        $users = User::where('department_id', $department)->get();

        if ($users->isEmpty()) {
            return response()->json(['message' => 'No users found for this department.'], 404);
        }

        return response()->json($users, 200);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $userID)
    {
        //
        $user = User::findOrFail($userID);

        // Check if the authenticated user is an admin or the user being updated
        if (!$request->user()->isAdmin() && $request->user()->id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Only a super-admin can change an admin account or grant an admin role.
        if ($this->isAdminRoleId($user->user_role_id) && !$request->user()->isSuperAdmin()) {
            return $this->superAdminOnly();
        }

        $validated = $request->validate([
            'name' => 'sometimes|string',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'password' => 'sometimes|min:8',
            'department_id' => 'nullable|sometimes|exists:departments,id',
            'user_role_id' => 'sometimes|exists:user_roles,id',
        ]);

        if (isset($validated['user_role_id']) && $this->isAdminRoleId($validated['user_role_id']) && !$request->user()->isSuperAdmin()) {
            return $this->superAdminOnly();
        }

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json($user);
    }

    public function userProfile(Request $request)
    {
        return response()->json($request->user()->load(['userRole', 'department']));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'sometimes|string',
            //'email' => 'sometimes|email|unique:users,email,' . $user->id,
            //'password' => 'sometimes|min:6',
            //'department_id' => 'nullable|exists:departments,id'
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json(['status' => 'success', 'message' => 'Profile updated successfully', 'user' => $user]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request, $userID)
    {
        //
    	$user = User::findOrFail($userID);

        if ($this->isAdminRoleId($user->user_role_id) && !$request->user()->isSuperAdmin()) {
            return $this->superAdminOnly();
        }

        $user->delete();
        return response()->json(['message' => 'User deleted'], 201);// not allowed 403
    }

    private function isAdminRoleId($roleId): bool
    {
        return UserRole::whereKey($roleId)->whereIn('name', ['admin', 'super-admin'])->exists();
    }

    private function superAdminOnly()
    {
        return response()->json(['message' => 'Only a super-admin can manage admin users or roles.'], 403);
    }
}
