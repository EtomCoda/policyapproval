<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\DocRoomStatus;
use App\Models\DocRoomRequest;
use App\Models\DocRoomAttachment;
use Illuminate\Http\Request;

use App\Mail\{DocRoomRequestCreatedMail, DocRoomRequestStatusUpdatedMail};

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class DocRoomRequestController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $roleName = $user->userRole->name ?? null;

        if (in_array($roleName, ['docroom-staff', 'admin', 'super-admin'])) {
            $requests = DocRoomRequest::latest()
                ->with(['attachments', 'status', 'department', 'user', 'assignedStaff'])
                ->get();

            return response()->json($requests);
        }

        $requests = DocRoomRequest::where('user_id', $user->id)
            ->latest()
            ->with(['attachments', 'status', 'department', 'user', 'assignedStaff'])
            ->get();

        return response()->json($requests);
    }

    /**
     * Display the specified resource.
     *
     * @param  string  $uuid
     * @return \Illuminate\Http\Response
     */
    public function show($uuid)
    {
        $docRoomRequest = DocRoomRequest::with(['attachments', 'status', 'department', 'user'])
            ->where('uuid', $uuid)
            ->first();

        if (!$docRoomRequest) {
            return response()->json(['message' => 'Document Room request not found'], 404);
        }

        $user = auth()->user();
        $roleName = $user->userRole->name ?? null;

        if (
            $docRoomRequest->user_id !== $user->id &&
            !in_array($roleName, ['docroom-staff', 'admin', 'super-admin'])
        ) {
            return response()->json(['message' => 'You are not authorized to view this request'], 403);
        }

        return response()->json($docRoomRequest, 200);
    }

    /**
     * Store a newly created resource in storage (authenticated users).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validated = $this->validateRequest($request);

        $pendingStatusId = DocRoomStatus::where('name', 'Pending')->value('id');

        $user = auth()->user();

        $docRoomRequest = DocRoomRequest::create([
            'user_id' => $user->id,
            'requester_name' => $validated['requester_name'],
            'requester_email' => $validated['requester_email'],
            'programme_title' => $validated['programme_title'] ?? null,
            'department_id' => $validated['department_id'] ?? null,
            'department_other' => $validated['department_other'] ?? null,
            'purpose' => $validated['purpose'],
            'job_types' => $validated['job_types'],
            'total_pages' => $validated['total_pages'],
            'total_copies' => $validated['total_copies'],
            'paper_type' => $validated['paper_type'],
            'paper_output' => $validated['paper_output'],
            'remark' => $validated['remark'] ?? null,
            'pickup_preference' => $validated['pickup_preference'] ?? null,
            'consent' => true,
            'status_id' => $pendingStatusId,
        ]);

        $docRoomRequest->reference = $this->generateReference($docRoomRequest->id);
        $docRoomRequest->save();

        $attachmentError = $this->storeAttachments($request, $docRoomRequest);
        if ($attachmentError) {
            return $attachmentError;
        }

        try {
            Mail::to($docRoomRequest->requester_email)->send(new DocRoomRequestCreatedMail($docRoomRequest));
        } catch (\Exception $e) {
            Log::error('Failed to send Document Room request created email: ' . $e->getMessage());
        }

        return response()->json($docRoomRequest->load('attachments'), 201);
    }

    /**
     * Store a newly created resource in storage (guest / unauthenticated users).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function storeGuestRequest(Request $request)
    {
        $validated = $this->validateRequest($request);

        $pendingStatusId = DocRoomStatus::where('name', 'Pending')->value('id');

        $userId = auth()->check() ? auth()->id() : null;

        $docRoomRequest = DocRoomRequest::create([
            'user_id' => $userId,
            'requester_name' => $validated['requester_name'],
            'requester_email' => $validated['requester_email'],
            'programme_title' => $validated['programme_title'] ?? null,
            'department_id' => $validated['department_id'] ?? null,
            'department_other' => $validated['department_other'] ?? null,
            'purpose' => $validated['purpose'],
            'job_types' => $validated['job_types'],
            'total_pages' => $validated['total_pages'],
            'total_copies' => $validated['total_copies'],
            'paper_type' => $validated['paper_type'],
            'paper_output' => $validated['paper_output'],
            'remark' => $validated['remark'] ?? null,
            'pickup_preference' => $validated['pickup_preference'] ?? null,
            'consent' => true,
            'status_id' => $pendingStatusId,
        ]);

        $docRoomRequest->reference = $this->generateReference($docRoomRequest->id);
        $docRoomRequest->save();

        $attachmentError = $this->storeAttachments($request, $docRoomRequest);
        if ($attachmentError) {
            return $attachmentError;
        }

        try {
            Mail::to($docRoomRequest->requester_email)->send(new DocRoomRequestCreatedMail($docRoomRequest));
        } catch (\Exception $e) {
            Log::error('Failed to send Document Room request created email: ' . $e->getMessage());
        }

        return response()->json($docRoomRequest->load('attachments'), 201);
    }

    /**
     * Shared validation rules for store() / storeGuestRequest().
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    protected function validateRequest(Request $request)
    {
        return $request->validate([
            'requester_name' => 'required|string',
            'requester_email' => 'required|email',
            'programme_title' => 'required|string',
            'department_id' => 'nullable|exists:departments,id',
            'department_other' => 'nullable|string',
            'purpose' => 'required|in:Official,Personal',
            'job_types' => 'required|array',
            'job_types.*' => 'string',
            'total_pages' => 'required|integer|min:1',
            'total_copies' => 'required|integer|min:1',
            'paper_type' => 'required|string',
            'paper_output' => 'required|array',
            'pickup_preference' => 'nullable|in:Immediately on arrival,Before 12 noon,Before close of business (4:30pm),Tomorrow',
            'remark' => 'nullable|string',
            'consent' => 'required|accepted',
            'files' => 'nullable|array',
            'files.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx|max:10240',
        ]);
    }

    /**
     * Generate the DCR-XXXXX reference for a Document Room request.
     *
     * @param  int  $id
     * @return string
     */
    protected function generateReference($id)
    {
        return 'DCR-' . str_pad($id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Store uploaded attachments for a Document Room request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\DocRoomRequest  $docRoomRequest
     * @return \Illuminate\Http\JsonResponse|null
     */
    protected function storeAttachments(Request $request, DocRoomRequest $docRoomRequest)
    {
        if (!$request->hasFile('files')) {
            return null;
        }

        $files = $request->file('files');

        if (count($files) > 10) {
            return response()->json(['message' => 'You may only upload up to 10 files.'], 422);
        }

        foreach ($files as $file) {
            if ($file->isValid()) {
                $filePath = $file->store('docroom-uploads', 'public');

                DocRoomAttachment::create([
                    'docroom_request_id' => $docRoomRequest->id,
                    'path' => Storage::url($filePath),
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                ]);
            }
        }

        return null;
    }

    /**
     * Update the status of a Document Room request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $uuid
     * @return \Illuminate\Http\Response
     */
    public function updateStatus(Request $request, $uuid)
    {
        $docRoomRequest = DocRoomRequest::where('uuid', $uuid)->first();

        if (!$docRoomRequest) {
            return response()->json(['message' => 'Document Room request not found'], 404);
        }

        $validated = $request->validate([
            'status_id' => 'required|exists:docroom_statuses,id',
        ]);

        $docRoomRequest->update([
            'status_id' => $validated['status_id'],
        ]);

        $status = DocRoomStatus::find($validated['status_id']);

        if ($status && $status->name === 'Ready for Pickup') {
            try {
                Mail::to($docRoomRequest->requester_email)->send(new DocRoomRequestStatusUpdatedMail($docRoomRequest));
            } catch (\Exception $e) {
                Log::error('Failed to send Document Room request status updated email: ' . $e->getMessage());
            }
        }

        return response()->json([
            'message' => 'Document Room request status updated successfully.',
            'request' => $docRoomRequest,
        ], 200);
    }

    /**
     * Assign a staff member to a Document Room request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $uuid
     * @return \Illuminate\Http\Response
     */
    public function assign(Request $request, $uuid)
    {
        $docRoomRequest = DocRoomRequest::where('uuid', $uuid)->first();

        if (!$docRoomRequest) {
            return response()->json(['message' => 'Document Room request not found'], 404);
        }

        $validated = $request->validate([
            'assigned_staff_id' => 'required|exists:users,id',
        ]);

        $docRoomRequest->update([
            'assigned_staff_id' => $validated['assigned_staff_id'],
        ]);

        return response()->json([
            'message' => 'Document Room request assigned successfully.',
            'request' => $docRoomRequest,
        ], 200);
    }

    /**
     * Get all Document Room requests for a given user id.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function getByUserId($id)
    {
        $requests = DocRoomRequest::where('user_id', $id)
            ->with(['attachments', 'status', 'department'])
            ->get();

        if ($requests->isEmpty()) {
            return response()->json(['message' => 'No Document Room requests found for this user.'], 404);
        }

        return response()->json($requests, 200);
    }

    /**
     * Get all Document Room requests for a given department id.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function getByDepartment($id)
    {
        $requests = DocRoomRequest::where('department_id', $id)
            ->with(['attachments', 'status', 'user'])
            ->get();

        if ($requests->isEmpty()) {
            return response()->json(['message' => 'No Document Room requests found for this department.'], 404);
        }

        return response()->json($requests, 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  string  $uuid
     * @return \Illuminate\Http\Response
     */
    public function destroy($uuid)
    {
        $docRoomRequest = DocRoomRequest::with('attachments')->where('uuid', $uuid)->first();

        if (!$docRoomRequest) {
            return response()->json(['message' => 'Document Room request not found'], 404);
        }

        foreach ($docRoomRequest->attachments as $attachment) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $attachment->path));
        }

        $docRoomRequest->delete();

        return response()->json([
            'message' => 'Document Room request deleted successfully.',
        ], 200);
    }

    /**
     * Stream an attachment back with a Content-Disposition: attachment header
     * so the browser downloads it instead of navigating to it. Downloading
     * via the authenticated API (rather than the public /storage URL directly)
     * also sidesteps `php artisan serve`'s static-file passthrough, which
     * never reaches Laravel's CORS middleware and would otherwise block the
     * frontend's cross-origin fetch.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function downloadAttachment($id)
    {
        $attachment = DocRoomAttachment::with('docRoomRequest')->find($id);

        if (!$attachment || !$attachment->docRoomRequest) {
            return response()->json(['message' => 'Attachment not found'], 404);
        }

        $docRoomRequest = $attachment->docRoomRequest;
        $user = auth()->user();
        $roleName = $user->userRole->name ?? null;

        if (
            $docRoomRequest->user_id !== $user->id &&
            !in_array($roleName, ['docroom-staff', 'admin', 'super-admin'])
        ) {
            return response()->json(['message' => 'You are not authorized to download this attachment'], 403);
        }

        $path = str_replace('/storage/', '', $attachment->path);

        return Storage::disk('public')->download($path, $attachment->original_name);
    }
}
