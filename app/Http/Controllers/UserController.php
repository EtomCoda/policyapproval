<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with(['userRole', 'department'])->orderBy('name')->get();

        return UserResource::collection($users);
    }

    public function store(Request $request)
    {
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

        $validated['user_role_id'] = $validated['user_role_id']
            ?? UserRole::where('name', 'user')->value('id');

        if ($this->isAdminRoleId($validated['user_role_id']) && !$request->user()->isSuperAdmin()) {
            return $this->superAdminOnly();
        }

        $user = User::create($validated);

        return (new UserResource($user->load(['userRole', 'department'])))
            ->response()->setStatusCode(201);
    }

    /**
     * Create many users in one transaction (Super Admin only, enforced by
     * the route middleware). All rows are validated first — including
     * duplicate emails within the payload — and either every user is
     * created or none are. Each row accepts name/email (required) and
     * optional password, department_id and user_role_id; when a row has
     * no password the request-level `default_password` is used, and when
     * that is also absent a random password is generated (the user must
     * then use password reset to sign in).
     */
    public function bulkStore(Request $request)
    {
        $validated = $request->validate([
            'users' => 'required|array|min:1|max:500',
            'users.*.name' => 'required|string|max:255',
            'users.*.email' => 'required|email|max:255|unique:users,email',
            'users.*.password' => 'nullable|string|min:8',
            'users.*.department_id' => 'nullable|exists:departments,id',
            'users.*.user_role_id' => 'nullable|exists:user_roles,id',
            'default_password' => 'nullable|string|min:8',
        ]);

        $seen = [];
        foreach ($validated['users'] as $index => $row) {
            $email = strtolower(trim($row['email']));
            if (isset($seen[$email])) {
                throw ValidationException::withMessages([
                    "users.{$index}.email" => 'This email appears more than once in the bulk list.',
                ]);
            }
            $seen[$email] = true;
        }

        $defaultRoleId = UserRole::firstOrCreate(
            ['name' => 'user'],
            ['is_admin' => false]
        )->id;

        $created = DB::transaction(function () use ($validated, $defaultRoleId) {
            $users = [];

            foreach ($validated['users'] as $row) {
                $password = $row['password'] ?? $validated['default_password'] ?? Str::random(12);

                $users[] = User::create([
                    'name' => trim($row['name']),
                    'email' => strtolower(trim($row['email'])),
                    'password' => Hash::make($password),
                    'department_id' => $row['department_id'] ?? null,
                    'user_role_id' => $row['user_role_id'] ?? $defaultRoleId,
                ]);
            }

            return $users;
        });

        $createdUsers = User::with(['userRole', 'department'])
            ->findMany(collect($created)->pluck('id'));

        return response()->json([
            'created' => $createdUsers->count(),
            'users' => UserResource::collection($createdUsers),
        ], 201);
    }

    public function show($userID)
    {
        return new UserResource(
            User::with(['userRole', 'department'])->findOrFail($userID)
        );
    }

    public function getByDepartment(Request $request, $department)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $users = User::with(['userRole', 'department'])
            ->where('department_id', $department)
            ->orderBy('name')
            ->get();

        return UserResource::collection($users);
    }

    public function update(Request $request, $userID)
    {
        $user = User::findOrFail($userID);

        if (!$request->user()->isAdmin() && $request->user()->id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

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

        if (isset($validated['user_role_id']) && $this->isAdminRoleId($validated['user_role_id'])
            && !$request->user()->isSuperAdmin()) {
            return $this->superAdminOnly();
        }

        if (isset($validated['user_role_id'])
            && $this->isSuperAdminUser($user)
            && !$this->isAdminRoleId($validated['user_role_id'])
            && User::query()->whereHas('userRole', fn ($q) => $q->where('name', 'super-admin'))->count() <= 1) {
            return response()->json(
                ['message' => 'The last super-admin account cannot be demoted.'],
                422
            );
        }

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return new UserResource($user->fresh(['userRole', 'department']));
    }

    public function userProfile(Request $request)
    {
        return new UserResource($request->user()->load(['userRole', 'department']));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'sometimes|string',
        ]);

        $user->update($validated);

        return new UserResource($user->fresh(['userRole', 'department']));
    }

    public function destroy(Request $request, $userID)
    {
        $user = User::findOrFail($userID);

        if ((int) $user->id === (int) $request->user()->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        if ($this->isAdminRoleId($user->user_role_id) && !$request->user()->isSuperAdmin()) {
            return $this->superAdminOnly();
        }

        if ($this->isSuperAdminUser($user)
            && User::query()->whereHas('userRole', fn ($q) => $q->where('name', 'super-admin'))->count() <= 1) {
            return response()->json(['message' => 'The last super-admin account cannot be deleted.'], 422);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json(null, 204);
    }

    private function isAdminRoleId($roleId): bool
    {
        return $roleId && UserRole::whereKey($roleId)->whereIn('name', ['admin', 'super-admin'])->exists();
    }

    private function isSuperAdminUser(User $user): bool
    {
        return $user->userRole?->name === 'super-admin';
    }

    private function superAdminOnly()
    {
        return response()->json(['message' => 'Only a super-admin can manage admin users or roles.'], 403);
    }
}
