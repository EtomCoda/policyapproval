<?php

namespace App\Http\Controllers;

use App\Models\Priority;
use Illuminate\Http\Request;

class PriorityController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
        return response()->json(Priority::all());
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
            'weight' => 'required|integer',
        	'max_response_time' => 'required|integer',
        ]);

        $priority = Priority::create($validated);

        return response()->json($priority, 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($priorityId)
    {
        //
        return response()->json($priority = Priority::findOrFail($priorityId));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Priority $priority)
    {
        //
        $validated = $request->validate([
            'name' => 'sometimes|string',
            'weight' => 'sometimes|integer',
        	'max_response_time' => 'sometimes|integer',
        ]);

        $priority->update($validated);

        return response()->json($priority);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Priority $priority)
    {
        //
        //$priority->delete();
        return response()->json(['message' => 'Priority deleted successfully']);
    }
}
