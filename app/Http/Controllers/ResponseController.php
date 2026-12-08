<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserRole;
use App\Models\Ticket;

use App\Models\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\TicketResponseMail;

class ResponseController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    /**
     * @OA\Get(
     *     path="/api/responses",
     *     tags={"Responses"},
     *     summary="Get list of responses",
     *     description="Returns all responses",
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation"
     *     )
     * )
     */

    public function index()
    {
        // Fetch all responses with their associated request
        $responses = Response::with('ticket')->get();



        // Wrap the result in a JSON response
        return response()->json($responses);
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
        // Validate the incoming data
        $validated = $request->validate([
            'ticket_id' => 'required|exists:tickets,id',
            'content' => 'required|string',
            'files' => 'nullable|array',
            'files.*' => 'file|mimes:jpg,png,pdf,csv,xls,xlsx|max:' . env('MAX_FILE_SIZE'),
        ]);

        $fileUrls = [];

        // Check if multiple files are uploaded and process them
        try {
            if ($request->hasFile('files')) {
                foreach ($request->file('files') as $file) {
                    if ($file->isValid()) {
                        $originalName = $file->getClientOriginalName();
                        $filename = time() . '_' . uniqid() . '_' . $originalName;
                        $filePath = $file->storeAs('uploads', $filename, 'public');
                        $fileUrls[] = Storage::url($filePath);
                    }
                }
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'File upload failed.',
                'error' => $e->getMessage()
            ], 202);
        }
    
    	$user = auth()->user();

        // Create a new response
        $response = Response::create([
            'ticket_id' => $validated['ticket_id'],
        	'user_id' => $user->id,
            'content' => $validated['content'],
            'files' => json_encode($fileUrls), // Store as JSON
        ]);

        // Notify the other party of the new response
        try {
            $ticket = Ticket::with(['priority', 'status', 'assignedAdmin', 'user'])
                ->find($validated['ticket_id']);

            if ($ticket) {
                $senderRole = optional(UserRole::find($user->user_role_id))->name;
                $isStaff = in_array($senderRole, ['admin', 'super-admin', 'support1', 'support2']);

                $recipient = null;
                if ($isStaff) {
                    // Staff replied -> notify ticket owner
                    $recipient = User::find($ticket->user_id);
                } else {
                    // Ticket owner replied -> notify assigned admin (fallback: dept admins)
                    if ($ticket->assigned_admin_id) {
                        $recipient = User::find($ticket->assigned_admin_id);
                    }
                    if (!$recipient || !$recipient->email) {
                        $adminRoleIds = UserRole::whereIn('name', ['admin', 'super-admin'])->pluck('id');
                        $deptAdmins = User::whereIn('user_role_id', $adminRoleIds)
                            ->where('department_id', $ticket->department_id)
                            ->get();
                        foreach ($deptAdmins as $admin) {
                            if ($admin->email && $admin->id !== $user->id) {
                                Mail::to($admin->email)->send(new TicketResponseMail($ticket, $response, $user->name));
                            }
                        }
                        $recipient = null; // already sent above
                    }
                }

                if ($recipient && $recipient->email && $recipient->id !== $user->id) {
                    Mail::to($recipient->email)->send(new TicketResponseMail($ticket, $response, $user->name));
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to send response notification email: ' . $e->getMessage());
        }

        return response()->json($response, 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Response  $response
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        // Fetch a specific response by ID
        $response = Response::with('ticket')->findOrFail($id);

        return response()->json($response);
    }

	public function getByTicketId(Request $request, $ticketId)
	{
    	$user = $request->user();

    	// Load ticket with relationships
    	$ticket = Ticket::with('department')->find($ticketId);

    	if (!$ticket) {
        	return response()->json(['message' => 'Ticket not found.'], 404);
    	}

    	// Get the current user's role name
    	$userRole = optional(UserRole::find($user->user_role_id))->name;

    	// Authorization logic
    	$isOwner = $ticket->user_id === $user->id;
    	$isAssignedAdmin = $ticket->assigned_admin_id === $user->id;
    	$isSuperAdmin = $userRole === 'super-admin';
    	$isAdminInSameDept = $userRole === 'admin' && $user->department_id === $ticket->department_id;

    	if (!($isOwner || $isAssignedAdmin || $isSuperAdmin || $isAdminInSameDept)) {
        	return response()->json(['message' => 'You are not authorized to view responses for this ticket.'], 403);
    	}

    	// Fetch responses
    	$responses = Response::where('ticket_id', $ticketId)->get();

    	if ($responses->isEmpty()) {
        	return response()->json(['message' => 'No responses found for this ticket.'], 404);
    	}

   		return response()->json($responses, 200);
	}


    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Response  $response
     * @return \Illuminate\Http\Response
     */
    public function edit(Response $response)
    {
        //
        return response()->json($response, 201);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Response  $response
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $ResponseId)
{
    // Get the authenticated user
    $user = $request->user();

    // Find the response
    $existingResponse = Response::findOrFail($ResponseId);

    // Get the user's role
    $userRole = optional(UserRole::find($user->user_role_id))->name;

    // Only allow the response owner or a super-admin
    if ($existingResponse->user_id !== $user->id && $userRole !== 'super-admin') {
        return response()->json(['error' => 'Unauthorized to update this response.'], 403);
    }

    // Validate input
    $validated = $request->validate([
        'content' => 'required|string',
        'files' => 'nullable|file|mimes:jpg,png,pdf,csv,xls,xlsx|max:10240',
    ]);

    // Reject empty updates
    if (empty($validated['content']) && !$request->hasFile('files')) {
        return response()->json(['error' => 'No data to update. Please provide content or a file.'], 400);
    }

    // Update content if provided
    if (isset($validated['content'])) {
        $existingResponse->content = $validated['content'];
    }

    // Update user_id if provided (but always assign to current user)
    if (isset($validated['user_id'])) {
        $existingResponse->user_id = $user->id;
    }

    // Handle file upload
    try {
        if ($request->hasFile('files') && $request->file('files')->isValid()) {
            if ($existingResponse->files) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $existingResponse->files));
            }

            $originalName = $request->file('files')->getClientOriginalName();
            $filename = time() . '_' . $originalName;
            $filePath = $request->file('files')->storeAs('uploads', $filename, 'public');
            $existingResponse->files = Storage::url($filePath);
        }
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'File upload failed.',
            'error' => $e->getMessage()
        ], 500);
    }

    // Save response
    $existingResponse->save();

    return response()->json([
        'message' => 'Response updated successfully.',
        'request' => $existingResponse,
    ], 200);
}


	public function getAdminName($responseID)//NOT IN USE
    {
        // Fetch the response by ID
        $response = Response::find($responseID);

        if (!$response) {
            return response()->json(['error' => 'Response not found.'], 404);
        }

        // Fetch the ticket associated with the response
        $ticket = Ticket::find($response->ticket_id);

        if (!$ticket) {
            return response()->json(['error' => 'Ticket not found.'], 404);
        }//$ticket->assigned_admin_id

        // Fetch the admin name associated with the ticket
        $adminName = User::where('id', $response->ticket->assigned_admin_id)->value('name');

        return response()->json(['admin_name' => $adminName], 200);
    }

	public function getResponderName($responseID)
    {
        // Fetch the response by ID
        $response = Response::find($responseID);

        if (!$response) {
            return response()->json(['error' => 'Response not found.'], 404);
        }

        // Fetch the admin name associated with the ticket
        $responderName = User::where('id', $response->user_id)->value('name');

        return response()->json(['responder_name' => $responderName], 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Response  $response
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        // Delete a specific response
        $existingResponse = Response::find($id);

        if (!$existingResponse) {
            return response()->json(['error' => 'Response not found.'], 404);
        }

        // Delete associated file if it exists
        if ($existingResponse->files) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $existingResponse->files));
        }

        // Save updates
        $existingResponse->delete();

        return response()->json([
            'message' => 'Response deleted successfully.',
        ], 200);
    }

	public function deleteAll()
    {
        // Delete all responses
        $responses = Response::all();

        foreach ($responses as $response) {
            // Delete associated file if it exists
            if ($response->files) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $response->files));
            }
            $response->delete();
        }

        return response()->json([
            'message' => 'All responses deleted successfully.',
        ], 200);
    }
}