<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
        $locations = Location::all();
        if ($locations->isEmpty()) {
            return response()->json(['message' => 'No locations found.'], 404);
        }
        return response()->json($locations, 200);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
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
            'parent_location_id' => 'nullable|exists:locations,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);
    
    	// Set default if not supplied
        $validated['status'] = $validated['status'] ?? 'active';
        $validated['created_by'] = auth()->id();
        $location = Location::create($validated);
        return response()->json(['message' => 'Location created successfully', 'location' => $location], 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Location  $location
     * @return \Illuminate\Http\Response
     */
    public function show($locationId)
    {
        // 
        $location = Location::find($locationId);
        if (!$location) {
            return response()->json(['message' => 'Location not found'], 404);
        }
        return response()->json($location, 200);
    }

    public function getByParentId($parentId)
    {
        // Fetch categories where parent_category_id matches the given ID
        $locations = Location::where('parent_location_id', $parentId)->get();

        if ($locations->isEmpty()) {
            return response()->json(['message' => 'No locations found for this parent category.'], 404);
        }

        return response()->json($locations, 200);
    }

    public function getAllParentId($locationId)
    {
        $locationHierarchy = [];

        while ($locationId) {
            $location = Location::find($locationId);

            if (!$location) {
                break; // Stop if location not found
            }

            $locationHierarchy[] = $location->name; // Add current location to result

            // If this location has no parent or parent is 0/null, stop
            if (!$location->parent_location_id || $location->parent_location_id == 0) {
                break;
            }

            // Set next locationId to parent
            $locationId = $location->parent_location_id;
        }

        if (empty($locationHierarchy)) {
            return response()->json(['message' => 'No valid location hierarchy found.'], 404);
        }

        return response()->json($locationHierarchy, 200);
    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Location  $location
     * @return \Illuminate\Http\Response
     */
    public function edit(Location $location)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Location  $location
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Location $location)
    {
        //
        $validated = $request->validate([
            'parent_location_id' => 'nullable|exists:locations,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $location->update($validated);
        return response()->json(['message' => 'Location updated successfully', 'location' => $location]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Location  $location
     * @return \Illuminate\Http\Response
     */
    public function destroy(Location $location)
    {
        //
        $location->delete();
        return response()->json(['message' => 'Location deleted successfully'], 200);
    }
}