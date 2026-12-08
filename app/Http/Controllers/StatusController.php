<?php

namespace App\Http\Controllers;

use App\Models\Status;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    /**
     * @OA\Get(
     *     path="/api/statuses",
     *   tags={"Statuses"},
     *  summary="Get list of statuses",
     * description="Returns all statuses",
     * security={},
     *   @OA\Response(
     *       response=200,
     *     description="Successful operation"
     *  )
     * )
     */

    public function index()
    {
        //
        return response()->json(Status::all());
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    /* public function create()
    {
        //
    } */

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
        ]);

        $status = Status::create($validated);

        return response()->json($status, 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Status  $status
     * @return \Illuminate\Http\Response
     */
    public function show($statusId)
    {
                 //
        $status = Status::find($statusId);
        if (!$status) {
            return response()->json(['message' => 'Status not found'], 404);
        }  //will auto check if it exist and retun default error message from handler.php
        return response()->json($status);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Status  $status
     * @return \Illuminate\Http\Response
     */
    /* public function edit(Status $status)
    {
        //
    }
 */
    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Status  $status
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Status $status)
    {

        $validated = $request->validate([
            'name' => 'nullable|string',
        ]);

        $status->update($validated);

        return response()->json($status);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Status  $status
     * @return \Illuminate\Http\Response
     */
    public function destroy(Status $status)
    {
        $status->delete();
        return response()->json(['message' => 'Status deleted successfully']);
    }
}
