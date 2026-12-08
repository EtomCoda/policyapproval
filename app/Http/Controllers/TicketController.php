<?php

namespace App\Http\Controllers;

use random;
use App\Models\User;
use App\Models\UserRole;
use App\Models\Status;
use Illuminate\Support\Carbon;

use App\Models\Ticket;
use App\Models\Response;
use function Psy\debug;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

use App\Mail\{TicketCreatedMail, TicketClosedMail, TicketReassignedCurrentMail, TicketReassignedNewMail, TicketReopenedMail};

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use App\Traits\TicketReportFormatter;


class TicketController extends Controller
{
    use TicketReportFormatter;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    /**
     * @OA\Get(
     *     path="/api/tickets",
     *     tags={"Tickets"},
     *     summary="Get list of tickets",
     *     description="Returns all tickets",
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation"
     *     )
     * )
     */

    public function index()
    {
        // Admins see all requests, users see their own
        $user = auth()->user();

        $roleName = $user->userRole->name ?? null;

        if (in_array($roleName, ['admin', 'super-admin'])) {
            $tickets = Ticket::latest()->with(['user', 'status', 'priority'])->get(); // Add eager loading if needed
            return response()->json($tickets);
        }

        $tickets = Ticket::where('user_id', $user->id)
            ->latest()
            ->with(['user', 'status', 'priority']) // Eager load to prevent stale data
            ->get();

        return response()->json($tickets);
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
        // This is the function for authenticated users only (Registered Users)

        // Validate the incoming request for authenticated users
        $validated = $request->validate([
            'title' => 'required|string',
            'content' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'sub_categories' => 'nullable|array', // Ensure it's an array
            'sub_categories.*' => 'nullable|exists:categories,id', // Each element of the array must be a valid category ID
            'assigned_admin_id' => 'nullable|exists:users,id', // Optional for registered users
            'department_id' => 'required|exists:departments,id',
            'priority_id' => 'required|exists:priorities,id',
            'status_id' => 'required|exists:statuses,id',
            'files' => 'nullable|array',
            'files.*' => 'file|mimes:jpg,png,pdf,csv,xls,xlsx|max:10240',
            'location_id' => 'nullable|exists:locations,id',
        ]);

        // Initialize the $fileUrl as null (in case no file is uploaded)
        $fileUrls = [];

        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                if ($file->isValid()) {
                    $filePath = $file->store('uploads', 'public');
                    $fileUrls[] = Storage::url($filePath);
                }
            }
        }

        // Get the role IDs for support1 and support2
        $supportRoleIds = UserRole::whereIn('name', ['support1', 'support2'])->pluck('id');
    
    	// Get the IDs for statuses that should be excluded (Completed and Rejected)
        $excludedStatusIds = Status::whereIn('name', ['Completed', 'Rejected'])->pluck('id')->toArray();

        // Get the admins from the selected department who are assigned
        // to the chosen category via the category_user pivot.
        $admins = User::where('department_id', $validated['department_id'])
            ->whereIn('user_role_id', $supportRoleIds)
            ->whereHas('categories', function ($q) use ($validated) {
                $q->where('categories.id', $validated['category_id']);
            })
            ->get();

       	// Step 2: If no support1/support2, try admins in the same department
		if ($admins->isEmpty()) {
    		$adminRoleId = UserRole::where('name', 'admin')->value('id');

    		$admins = User::where('department_id', $validated['department_id'])
        		->where('user_role_id', $adminRoleId)
        		->get();
		}

		// Step 3: If still empty, assign to any super-admin
        if ($admins->isEmpty()) {
            $superAdminRoleId = UserRole::where('name', 'super-admin')->value('id');

            $admins = User::where('user_role_id', $superAdminRoleId)->get();

            if ($admins->isEmpty()) {
                return response()->json([
                    'message' => 'No admins or super-admins available to be assigned to this ticket.'
                ], 404);
            }
        }

        // Find the admin with the least number of tickets in progress
        $adminWithLeastTickets = null;
        $minTicketsCount = PHP_INT_MAX;

        foreach ($admins as $admin) {
            // Count the tickets assigned to this admin with status "in progress"
            $ticketsCount = Ticket::where('assigned_admin_id', $admin->id)
                ->whereNotIn('status_id', $excludedStatusIds)
                ->count();

            if ($ticketsCount < $minTicketsCount) {
                $minTicketsCount = $ticketsCount;
                $adminWithLeastTickets = $admin;
            }
        }

        if (!$adminWithLeastTickets) {
            return response()->json(['message' => 'No available admin found.'], 404);
        }

        $user = auth()->user();

        // Create the ticket entry for the authenticated user
        $ticket = Ticket::create([
            'user_id' => $user->id, // Get authenticated user's ID
            'title' => $validated['title'],
            'content' => $validated['content'],
            'department_id' => $validated['department_id'],
            'category_id' => $validated['category_id'],
            'sub_categories' => $validated['sub_categories'] ?? [],
            'assigned_admin_id' => $adminWithLeastTickets->id, // Assign to the admin with least tickets in progress
            'priority_id' => $validated['priority_id'],
            'status_id' => $validated['status_id'],
            'files' => json_encode($fileUrls),
            'location_id' => $validated['location_id'] ?? null,
        ]);

        try {
            // Send to the creator
            Mail::to($user->email)->send(new TicketCreatedMail($ticket));
        } catch (\Exception $e) {
            Log::error('Failed to send email to ticket creator: ' . $e->getMessage());
        }

        try {
            // Send to the assigned admin (if available)
            if ($adminWithLeastTickets && $adminWithLeastTickets->email) {
                Mail::to($adminWithLeastTickets->email)->send(new TicketCreatedMail($ticket));
            }
        } catch (\Exception $e) {
            Log::error('Failed to send email to assigned admin: ' . $e->getMessage());
        }

        return response()->json($ticket, 201);
    }

    public function storeGuestTicket(Request $request)
    {
        // This function allows guest users to submit a ticket

        // Validate the incoming request for guest users
        $validated = $request->validate([
            'guest_name' => 'required|string|max:255',
            'guest_email' => 'required|email|max:255',
            'title' => 'required|string',
            'content' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'sub_categories' => 'nullable|array', // Ensure it's an array
            'sub_categories.*' => 'nullable|exists:categories,id', // Each element of the array must be a valid category ID
            'department_id' => 'required|exists:departments,id',
            'priority_id' => 'required|exists:priorities,id',
            'status_id' => 'required|exists:statuses,id',
            'files' => 'nullable|array',
            'files.*' => 'file|mimes:jpg,png,pdf,csv,xls,xlsx|max:10240',
            'location_id' => 'nullable|exists:locations,id',
        ]);

        // Initialize the $fileUrl as null (in case no file is uploaded)
        $fileUrls = [];

        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                if ($file->isValid()) {
                    $filePath = $file->store('uploads', 'public');
                    $fileUrls[] = Storage::url($filePath);
                }
            }
        }

        // Check if the user is logged in
        if (auth()->check()) {
            // If the user is logged in, get their user_id
            $user = auth()->user();
        } else {
            // If the user is not logged in, check if the user already exists in the system
            $existingUser = User::where('email', $validated['guest_email'])->first();

            if ($existingUser) {
                // If the user exists, prompt them to log in
                return response()->json(['message' => 'User already exists. Please log in to submit a ticket.'], 401);
            }

            $userRoleId = UserRole::where('name', 'user')->value('id');

            // Create a temporary guest user, or alternatively, you could store guest details in the ticket directly
            $user = User::create([
                'name' => $validated['guest_name'],
                'email' => $validated['guest_email'],
                'password' => Hash::make(Str::random(16)), // Generate a random password
                'user_role_id' => $userRoleId, // Mark as user
            ]);
        }

        // Make sure the user is valid
        if (!$user) {
            return response()->json(['message' => 'Failed to create or retrieve the user.'], 500);
        }

        // Get the role IDs for support1 and support2
        $supportRoleIds = UserRole::whereIn('name', ['support1', 'support2'])->pluck('id');

        // Get the IDs for statuses that should be excluded (Completed and Rejected)
        $excludedStatusIds = Status::whereIn('name', ['Completed', 'Rejected'])->pluck('id')->toArray();

        // Get the admins from the selected department who are assigned
        // to the chosen category via the category_user pivot.
        $admins = User::where('department_id', $validated['department_id'])
            ->whereIn('user_role_id', $supportRoleIds)
            ->whereHas('categories', function ($q) use ($validated) {
                $q->where('categories.id', $validated['category_id']);
            })
            ->get();

        // Step 2: If no support1/support2, try admins in the same department
		if ($admins->isEmpty()) {
    		$adminRoleId = UserRole::where('name', 'admin')->value('id');

    		$admins = User::where('department_id', $validated['department_id'])
        		->where('user_role_id', $adminRoleId)
        		->get();
		}

		// Step 3: If still empty, assign to any super-admin
        if ($admins->isEmpty()) {
            $superAdminRoleId = UserRole::where('name', 'super-admin')->value('id');

            $admins = User::where('user_role_id', $superAdminRoleId)->get();

            if ($admins->isEmpty()) {
                return response()->json([
                    'message' => 'No admins or super-admins available to be assigned to this ticket.'
                ], 404);
            }
        }

        // Select admin with the least number of tickets excluding Completed/Rejected statuses
        $adminWithLeastTickets = null;
        $minTicketsCount = PHP_INT_MAX;
    	$ticketCount = 0;

        foreach ($admins as $admin) {
            $ticketCount = Ticket::where('assigned_admin_id', $admin->id)
                ->whereNotIn('status_id', $excludedStatusIds)
                ->count();

            if ($ticketCount < $minTicketsCount) {
                $minTicketsCount = $ticketCount;
                $adminWithLeastTickets = $admin;
            }
        }

        if (!$adminWithLeastTickets) {
            return response()->json(['message' => 'No available admin found.'], 404);
        }

        // Create the ticket entry for the guest user
        $ticket = Ticket::create([
            'user_id' => $user->id, // Associate the user
            'title' => $validated['title'],
            'content' => $validated['content'],
            'department_id' => $validated['department_id'],
            'category_id' => $validated['category_id'],
            'sub_categories' => $validated['sub_categories'] ?? [],
            'assigned_admin_id' => $adminWithLeastTickets->id, // Assign to the admin with least tickets in progress
            'priority_id' => $validated['priority_id'],
            'status_id' => $validated['status_id'],
            'files' => json_encode($fileUrls),
            'location_id' => $validated['location_id'] ?? null,
        ]);

        try {
            // Send to the creator
            Mail::to($user->email)->send(new TicketCreatedMail($ticket));
        } catch (\Exception $e) {
            Log::error('Failed to send email to ticket creator: ' . $e->getMessage());
        }

        try {
            // Send to the assigned admin (if available)
            if ($adminWithLeastTickets && $adminWithLeastTickets->email) {
                Mail::to($adminWithLeastTickets->email)->send(new TicketCreatedMail($ticket));
            }
        } catch (\Exception $e) {
            Log::error('Failed to send email to assigned admin: ' . $e->getMessage());
        }

        return response()->json($ticket, 201);
    }

    //route to reassign ticket to another admin
    public function reassignTicket(Request $request, $ticketId)
    {
        $ticket = Ticket::find($ticketId);

        if (!$ticket) {
            return response()->json(['error' => 'Ticket not found.'], 404);
        }
    
    	$currentAssignedAdmin =  $ticket->assigned_admin_id;
		$assignedAdminEmail = User::find($currentAssignedAdmin)?->email;

        // Validate the incoming request (only checks if the user exists)
        $validated = $request->validate([
            'assigned_admin_id' => 'required|exists:users,id',
        ]);

        // Find the user and check their role
        $admin = User::find($validated['assigned_admin_id']);

        $validAdminRoleIds = UserRole::whereIn('name', ['admin', 'support1', 'support2'])->pluck('id')->toArray();

        if (!in_array($admin->user_role_id, $validAdminRoleIds)) {
            return response()->json(['error' => 'User is not a valid admin.'], 400);
        }

        // Check if the ticket is already assigned to the specified admin
        if ($ticket->assigned_admin_id == $admin->id) {
            return response()->json(['error' => 'Ticket is already assigned to this admin.'], 400);
        }

        // Update the ticket
        $ticket->update([
            'assigned_admin_id' => $admin->id,
        ]);
    
    	////////////////////////////////
    	try {
            // Send to the creator
            Mail::to($admin->email)->send(new TicketReassignedNewMail($ticket));
        } catch (\Exception $e) {
            Log::error('Failed to send email to newly assigned admin: ' . $e->getMessage());
        }

        try {
            // Send to the previously assigned admin (if available)
            Mail::to($assignedAdminEmail)->send(new TicketReassignedCurrentMail($ticket));
        } catch (\Exception $e) {
            Log::error('Failed to send email to previous admin: ' . $e->getMessage());
        }
    
		//////////////////////////////////
        return response()->json([
            'message' => 'Ticket reassigned successfully.',
            'ticket' => $ticket,
        ], 200);
    }


    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request, $ticketId)
    {
        // Get the authenticated user
        $user = $request->user();

        //
        $foundTicket = Ticket::with('user')->find($ticketId);

        if (!$foundTicket) {
            return response()->json(['message' => 'Ticket not found'], 404);
        }

        // Ensure the `user_id` is accessible
        if (!isset($foundTicket->user_id)) {
            return response()->json(['message' => 'Ticket owner information is missing.'], 500);
        }
        //return response()->json($user,200);

        // Fetch role IDs for admin and super-admin
        $adminRoleIds = UserRole::whereIn('name', ['admin', 'super-admin'])->pluck('id')->toArray();

        // Check if the user is the ticket owner, assigned admin, or has admin/super-admin role
        if (
            $foundTicket->user_id !== $user->id &&                 // not the ticket creator
            $foundTicket->assigned_admin_id !== $user->id &&       // not the assigned admin
            !in_array($user->user_role_id, $adminRoleIds)          // not an admin/super-admin
        ) {
            return response()->json(['message' => 'You are not authorized to view this ticket'], 403);
        }

        // Return the request details
        return response()->json($foundTicket, 200);
    }

    public function getByAssignedAdmin($adminId)
    {
        $tickets = Ticket::where('assigned_admin_id', $adminId)->get();

        if ($tickets->isEmpty()) {
            return response()->json(['message' => 'No tickets found for this admin.'], 404);
        }

        return response()->json($tickets, 200);
    }

    public function getByUserId($user)
    {
        // Retrieve all responses for the given request ID
        $tickets = Ticket::where('user_id', $user)->get();

        if ($tickets->isEmpty()) {
            return response()->json(['message' => 'No tickets found for this user.'], 404);
        }

        return response()->json($tickets, 200);
    }

    public function getByDepartment($department)
    {
        // Retrieve all responses for the given request ID
        $tickets = Ticket::where('department_id', $department)
            ->with(['user', 'status', 'priority'])
            ->get();

        if ($tickets->isEmpty()) {
            return response()->json(['message' => 'No tickets found for this department.'], 404);
        }

        return response()->json($tickets, 200);
    }

    public function getByStatus($status)
    {
        // Retrieve all responses for the given request ID
        $tickets = Ticket::where('status_id', $status)->get();

        if ($tickets->isEmpty()) {
            return response()->json(['message' => 'No tickets found for this status.'], 404);
        }

        return response()->json($tickets, 200);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function edit(Request $request)
    {
        //
        return response()->json(201);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    /* public function edit(Request $request, Ticket $ticket)
    {
        // Get the authenticated user
        $user = $request->user();

        // Check if the user is the owner of the request or has admin/super-admin role
        if ($ticket->user_id !== $user->id && !in_array($user->role, ['admin', 'super-admin'])) {
            return response()->json(['message' => 'You are not authorized to edit this ticket'], 403);
        }
        //
        return response()->json(201);
    } */

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Ticket $ticketID)
    {
        // Find the ticket to update
        $ticket = Ticket::find($ticketID);

        if (!$ticket) {
            return response()->json(['error' => 'Ticket not found.'], 404);
        }

        $this->authorize('update', $ticket);


        //
        $validated = $request->validate([
            'user_id' => 'sometimes|exists:users,id',
            'content' => 'sometimes|string',
            'department_id' => 'sometimes|exists:departments,id',
            'category_id' => 'sometimes|exists:categories,id',
            'status_id' => 'sometimes|exists:statuses,id',
            'files' => 'nullable|file|mimes:jpg,png,pdf,csv,xls,xlsx|max:10240', // File validation (optional)
        ]);

        // Check if both content and file are not provided (blank PUT request)
        if (empty($validated['content']) && !$request->hasFile('file')) {
            return response()->json(['error' => 'No data to update. Please provide content or a file.'], 400);
        }

        // Update content if provided
        if (isset($validated['content'])) {
            $ticket->content = $validated['content'];
        }

        // Handle file upload if provided
        if ($ticket->hasFile('file')) {
            // Delete old file if exists
            if ($ticket->files) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $ticket->files));
            }

            // Store new file
            $filePath = $ticket->file('file')->store('uploads', 'public');
            $fileUrl = Storage::url($filePath);

            $ticket->files = $fileUrl;
        }


        $ticket->department_id = $validated['department_id'] ?? null;
        $ticket->status_id = $validated['status_id'] ?? null;

        // Save updates
        $ticket->save();

        return response()->json([
            'message' => 'Ticket updated successfully.',
            'request' => $ticket,
        ], 200);
    }

    public function updateStatus(Request $request, $ticketID)
    {
        // Find the ticket to update
        $ticket = Ticket::find($ticketID);

        // Validate the incoming request
        $validated = $request->validate([
            'status_id' => 'required|exists:statuses,id',
        ]);

        // Update the ticket status
        $ticket->update([
            'status_id' => $validated['status_id'],
        ]);

        return response()->json([
            'message' => 'Ticket status updated successfully.',
            'ticket' => $ticket,
        ], 200);
    }

    public function getAssignedAdminName($ticketID)
    {
        // Find the ticket to update
        $ticket = Ticket::find($ticketID);

        if (!$ticket) {
            return response()->json(['error' => 'Ticket not found.'], 404);
        }

        // Get the assigned admin's name
        $admin = User::find($ticket->assigned_admin_id);

        if (!$admin) {
            return response()->json(['error' => 'Assigned admin not found.'], 404);
        }

        return response()->json([
            'assigned_admin_name' => $admin->name,
        ], 200);
    }

    protected function calculateResponseTime($ticket)
    {
        $firstResponse = $ticket->responses->sortBy('created_at')->first();
        if (!$firstResponse) {
            return 'No response yet';
        }

        $diffInMinutes = $firstResponse->created_at->diffInMinutes($ticket->created_at);
        $hours = floor($diffInMinutes / 60);
        $minutes = $diffInMinutes % 60;

        return "{$hours}h {$minutes}m";
    }

    protected function calculateSLAStatus($ticket)
    {
        $maxMinutes = $ticket->priority->max_response_time ?? null;

        // Use updated_at as the completed time
        $completedAt = $ticket->updated_at;

        $durationMinutes = $ticket->created_at->diffInMinutes($completedAt);

        if (!$maxMinutes) {
            return 'No SLA defined';
        }

        // Check if the related status exists and if its name is 'completed'
        if (!$ticket->status || strtolower($ticket->status->name) !== 'completed') {
            return 'Ticket not completed';
        }

        return $durationMinutes <= $maxMinutes ? 'Met' : 'Breached';
    }

	public function monitorSLA()
	{
    // Get all tickets that are not yet completed or rejected
    	//$activeTickets = Ticket::with(['priority', 'status', 'assignedAdmin', 'assignedAdmin.userRole', 'assignedAdmin.support2'])
    	$activeTickets = Ticket::with(['priority', 'status', 'assignedAdmin', 'assignedAdmin.userRole'])
        	->whereHas('status', function ($query) {
            	$query->whereNotIn('name', ['Completed', 'Rejected']);
        	})
        	->get();
    
    	//return $activeTickets;

    $nearingBreach = [];
    $breached = [];
    $now = Carbon::now();

    foreach ($activeTickets as $ticket) {
        if (!$ticket->priority || !$ticket->priority->max_response_time) {
            continue; // Skip if SLA not defined
        }

        // SLA allowed time in minutes
        $maxMinutes = $ticket->priority->max_response_time;

        // Calculate elapsed minutes since creation
        $elapsedMinutes = $ticket->updated_at->diffInMinutes($now);

        $percentageElapsed = ($elapsedMinutes / $maxMinutes) * 100;
    
    	// Prepare extra SLA info
    $slaInfo = [
        'ticket' => $ticket,
        'maxmin' => $maxMinutes,
        'elapsedmin' => $elapsedMinutes,
        'percentage_elapsed' => round($percentageElapsed, 2),
    ];

        if ($percentageElapsed >= 100) {
            // SLA has been breached
            $breached[] = $slaInfo;
        } elseif ($percentageElapsed >= 30) {
            // Approaching SLA breach (80% or more elapsed)
            $nearingBreach[] = $slaInfo;
        }
    }

    // You can log or email these notifications, or return them for debugging
    return [
        'nearing_breach' => $nearingBreach,
        'breached' => $breached,
    ];
}

    public function report()
    {
        $tickets = Ticket::with([
            'user:id,name',
            'assignedAdmin:id,name',
            'status:id,name',
            'priority:id,name,max_response_time',
            'department:id,name,hod_id',
            'location:id,name,parent_location_id',
            'responses' => function ($query) {
                $query->latest();
            }
        ])->orderBy('created_at', 'asc')->get();

        $report = $this->formatTicketsForReport($tickets);

        return response()->json($report, 200);
    }

    public function reportByDepartment($departmentId)
    {
        $tickets = Ticket::with([
            'user:id,name',
            'assignedAdmin:id,name',
            'status:id,name',
            'priority:id,name,max_response_time',
            'department:id,name,hod_id',
            'location:id,name,parent_location_id',
            'responses' => function ($query) {
                $query->latest();
            }
        ])->where('department_id', $departmentId)->orderBy('created_at', 'asc')->get();

        $report = $this->formatTicketsForReport($tickets);

        return response()->json($report, 200);
    }

    public function reportBySupportUser($supportUserId)
    {
        $tickets = Ticket::with([
            'user:id,name',
            'assignedAdmin:id,name',
            'status:id,name',
            'priority:id,name,max_response_time',
            'department:id,name,hod_id',
            'location:id,name,parent_location_id',
            'responses' => function ($query) {
                $query->latest();
            }
        ])->where('assigned_admin_id', $supportUserId)->orderBy('created_at', 'asc')->get();

        $report = $this->formatTicketsForReport($tickets);

        return response()->json($report, 200);
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($ticketID)
    {
        // Find the request to update
        $existingTicket = Ticket::findorFail($ticketID);

        if (!$existingTicket) {
            return response()->json(['error' => 'Ticket not found.'], 404);
        }

        // Delete associated file if it exists
        if ($existingTicket->files) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $existingTicket->files));
        }

        // Save updates
        $existingTicket->delete();

        return response()->json([
            'message' => 'Ticket deleted successfully.',
        ], 200);
    }

    public function deleteAll()
    {
        $allTickets = Ticket::all();
        foreach ($allTickets as $ticket) {
            // Delete associated file if it exists
            if ($ticket->files) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $ticket->files));
            }
            $ticket->delete(); // Triggers model events like deleting files or relations
        }

        return response()->json([
            'message' => 'All tickets deleted successfully.',
        ], 200);
    }
}