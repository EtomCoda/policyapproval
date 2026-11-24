<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\Incident;
use App\Models\Department;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AnalysisController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * Get tickets analytics data
     */
    public function ticketsAnalytics(Request $request)
    {
        $user = $request->user();

        // Check authorization
        if (!in_array($user->userRole?->name, ['super-admin', 'admin', 'executive'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'department_id' => 'nullable|exists:departments,id',
            'user_id' => 'nullable|exists:users,id',
        ]);

        $query = Ticket::whereBetween('created_at', [
            Carbon::parse($validated['start_date'])->startOfDay(),
            Carbon::parse($validated['end_date'])->endOfDay(),
        ]);

        // Apply role-based filtering
        if ($user->userRole?->name === 'admin') {
            $query->where('department_id', $user->department_id);
        } elseif ($user->userRole?->name === 'executive') {
            // Executive sees all
        } elseif ($user->userRole?->name !== 'super-admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Apply department filter (if authorized)
        if (!empty($validated['department_id'])) {
            if ($user->userRole?->name === 'admin' && $validated['department_id'] != $user->department_id) {
                return response()->json(['message' => 'Cannot filter other departments'], 403);
            }
            $query->where('department_id', $validated['department_id']);
        }

        // Apply user filter
        if (!empty($validated['user_id'])) {
            $query->where('user_id', $validated['user_id']);
        }

        $tickets = $query->with('status', 'priority', 'department', 'user')->get();

        return response()->json([
            'total' => $tickets->count(),
            'by_status' => $tickets->groupBy('status.name')->map->count(),
            'by_priority' => $tickets->groupBy('priority.name')->map->count(),
            'by_department' => $tickets->groupBy('department.name')->map->count(),
            'by_date' => $tickets->groupBy(function ($item) {
                return $item->created_at->format('Y-m-d');
            })->map->count(),
            'raw_data' => $tickets,
        ]);
    }

    /**
     * Get incidents analytics data
     */
    public function incidentsAnalytics(Request $request)
    {
        $user = $request->user();

        // Check authorization
        if (!in_array($user->userRole?->name, ['super-admin', 'admin', 'executive'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'department_id' => 'nullable|exists:departments,id',
            'user_id' => 'nullable|exists:users,id',
        ]);

        $query = Incident::whereBetween('created_at', [
            Carbon::parse($validated['start_date'])->startOfDay(),
            Carbon::parse($validated['end_date'])->endOfDay(),
        ]);

        // Apply role-based filtering
        if ($user->userRole?->name === 'admin') {
            $query->where('department_id', $user->department_id);
        } elseif ($user->userRole?->name === 'executive') {
            // Executive sees all
        } elseif ($user->userRole?->name !== 'super-admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Apply department filter (if authorized)
        if (!empty($validated['department_id'])) {
            if ($user->userRole?->name === 'admin' && $validated['department_id'] != $user->department_id) {
                return response()->json(['message' => 'Cannot filter other departments'], 403);
            }
            $query->where('department_id', $validated['department_id']);
        }

        // Apply user filter
        if (!empty($validated['user_id'])) {
            $query->where('user_id', $validated['user_id']);
        }

        $incidents = $query->with('department', 'user')->get();

        return response()->json([
            'total' => $incidents->count(),
            'by_status' => $incidents->groupBy('status')->map->count(),
            'by_department' => $incidents->groupBy('department.name')->map->count(),
            'by_date' => $incidents->groupBy(function ($item) {
                return $item->created_at->format('Y-m-d');
            })->map->count(),
            'raw_data' => $incidents,
        ]);
    }
}
