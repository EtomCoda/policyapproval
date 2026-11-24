<?php

namespace App\Http\Controllers;

use App\Models\UserRole;
use Illuminate\Http\Request;

class UserRoleController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
        return response()->json(UserRole::all());
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
        return response()->json(201);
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
            'name' => 'required|string|unique:user_roles,name',
            'is_admin' => 'required|boolean',
        ]);

        $role = UserRole::create($validated);

        return response()->json($role, 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\UserRole  $userRole
     * @return \Illuminate\Http\Response
     */
    public function show($userRoleID)
    {
        //
        //find the user role by id
        $userRole = UserRole::find($userRoleID);
        if (!$userRole) {
            return response()->json(['message' => 'User role not found'], 404);
        }
        return response()->json($userRole);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\UserRole  $userRole
     * @return \Illuminate\Http\Response
     */
    public function edit(UserRole $userRole)
    {
        //
        return response()->json(201);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\UserRole  $userRole
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $userRoleID)
    {
         // Find the ticket to update
         $userRole = UserRole::findOrFail($userRoleID);
        
        //
        $validated = $request->validate([
            'name' => 'sometimes|required|string|unique:user_roles,name,' . $userRoleID,
            'is_admin' => 'sometimes|required|boolean',
        ]);
        $userRole->update($validated);
        return response()->json($userRole);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\UserRole  $userRole
     * @return \Illuminate\Http\Response
     */
    public function destroy($userRoleID)
    {
        //
        // Find the ticket to update
        $userRole = UserRole::findOrFail($userRoleID);
        $userRole->delete();
        return response()->json(['message' => 'User role deleted.'], 200);
    }
}
