<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Pagination\Paginator;

class IncidentController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Incident::class, 'incident');
    }

    /**
     * Display list of incidents with filtering and pagination
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Incident::with(['user', 'department', 'reviewer']);

        // Filter by role-based visibility
        if ($user->userRole->name === 'super-admin') {
            // Super-admin sees all
        } elseif ($user->userRole->name === 'admin') {
            // Admin sees own department + own incidents
            $query->where(function ($q) use ($user) {
                $q->where('department_id', $user->department_id)
                    ->orWhere('user_id', $user->id);
            });
        } else {
            // Support staff see own incidents + incidents in their department
            $query->where(function ($q) use ($user) {
                $q->where('department_id', $user->department_id)
                    ->orWhere('user_id', $user->id);
            });
        }

        // Apply filters
        if ($request->has('department_id') && $user->userRole->name === 'super-admin') {
            $query->where('department_id', $request->department_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('start_date')) {
            $query->whereDate('incident_date', '>=', $request->start_date);
        }

        if ($request->has('end_date')) {
            $query->whereDate('incident_date', '<=', $request->end_date);
        }

        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('unit', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('incident_details', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $incidents = $query->orderByDesc('created_at')->paginate(15);

        return response()->json($incidents);
    }

    /**
     * Display single incident
     */
    public function show(Incident $incident)
    {
        $incident->load(['user', 'department', 'reviewer']);
        return response()->json($incident);
    }

    /**
     * Store new incident
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'unit' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'incident_date' => 'required|date',
            'incident_time' => 'required|date_format:H:i',
            'incident_details' => 'required|string',
            'immediate_actions' => 'nullable|string',
            'outcome' => 'nullable|string',
            'recommendation' => 'nullable|string',
            'status' => 'required|in:draft,submitted,reviewed,approved,rejected',
            'files' => 'nullable|array',
            'files.*' => 'file|mimes:jpg,png,pdf,csv,xls,xlsx|max:10240',
        ]);

        $fileUrls = [];
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                if ($file->isValid()) {
                    $filePath = $file->store('incidents', 'public');
                    $fileUrls[] = Storage::url($filePath);
                }
            }
        }

        $validated['files'] = $fileUrls;
        $validated['user_id'] = $request->user()->id;

        $incident = Incident::create($validated);

        return response()->json($incident, 201);
    }

    /**
     * Update incident
     */
    public function update(Request $request, Incident $incident)
    {
        $validated = $request->validate([
            'department_id' => 'sometimes|required|exists:departments,id',
            'unit' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'incident_date' => 'sometimes|required|date',
            'incident_time' => 'sometimes|required|date_format:H:i',
            'incident_details' => 'sometimes|required|string',
            'immediate_actions' => 'nullable|string',
            'outcome' => 'nullable|string',
            'recommendation' => 'nullable|string',
            'files' => 'nullable|array',
            'files.*' => 'file|mimes:jpg,png,pdf,csv,xls,xlsx|max:10240',
        ]);

        // Handle new file uploads
        if ($request->hasFile('files')) {
            $fileUrls = $incident->files ?? [];
            foreach ($request->file('files') as $file) {
                if ($file->isValid()) {
                    $filePath = $file->store('incidents', 'public');
                    $fileUrls[] = Storage::url($filePath);
                }
            }
            $validated['files'] = $fileUrls;
        }

        $incident->update($validated);

        return response()->json($incident);
    }

    /**
     * Delete incident
     */
    public function destroy(Incident $incident)
    {
        // Delete associated files
        if ($incident->files) {
            foreach ($incident->files as $fileUrl) {
                $path = str_replace('/storage/', '', $fileUrl);
                Storage::disk('public')->delete($path);
            }
        }

        $incident->delete();

        return response()->json(null, 204);
    }

    /**
     * Submit incident (transition from draft to submitted)
     */
    public function submit(Request $request, Incident $incident)
    {
        if ($incident->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Only the creator can submit'], 403);
        }

        if ($incident->status !== 'draft') {
            return response()->json(['message' => 'Only draft incidents can be submitted'], 400);
        }

        $incident->update(['status' => 'submitted']);

        return response()->json($incident);
    }

    /**
     * Approve incident
     */
    public function approve(Request $request, Incident $incident)
    {
        $this->authorize('approve', $incident);

        $incident->update([
            'status' => 'approved',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return response()->json($incident);
    }

    /**
     * Reject incident with reason
     */
    public function reject(Request $request, Incident $incident)
    {
        $this->authorize('reject', $incident);

        $validated = $request->validate([
            'rejection_reason' => 'required|string',
        ]);

        $incident->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return response()->json($incident);
    }

    /**
     * Generate report from selected incidents (CSV or PDF)
     */
    public function generateReport(Request $request)
    {
        $validated = $request->validate([
            'incident_ids' => 'required|array',
            'incident_ids.*' => 'integer|exists:incidents,id',
            'format' => 'required|in:csv,pdf',
        ]);

        $user = $request->user();
        $incidentIds = $validated['incident_ids'];
        $format = $validated['format'];

        // Filter incidents based on user's permissions
        $query = Incident::whereIn('id', $incidentIds);

        if ($user->userRole->name !== 'super-admin') {
            $query->where(function ($q) use ($user) {
                $q->where('department_id', $user->department_id)
                    ->orWhere('user_id', $user->id);
            });
        }

        $incidents = $query->with(['user', 'department', 'reviewer'])->get();

        if ($incidents->isEmpty()) {
            return response()->json(['message' => 'No incidents found'], 404);
        }

        if ($format === 'pdf') {
            return $this->generatePdfReport($incidents);
        }

        return $this->generateCsvReport($incidents);
    }

    /**
     * Generate CSV report download
     */
    private function generateCsvReport($incidents)
    {
        $csv = $this->generateCsv($incidents);
        $filename = 'incident-report-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Generate PDF report download
     */
    private function generatePdfReport($incidents)
    {
        $html = $this->generatePdfHtml($incidents);
        $pdf = \PDF::loadHTML($html);

        $filename = 'incident-report-' . now()->format('Y-m-d-His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Generate HTML for PDF report
     */
    private function generatePdfHtml($incidents): string
    {
        $logoPath = public_path('logo.webp');
        $logoUrl = file_exists($logoPath) ? 'file://' . $logoPath : asset('logo.webp');

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Segoe UI, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.6;
            color: #333;
            margin: 30px;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #2c3e50;
        }
        .logo {
            max-width: 150px;
            height: auto;
        }
        .header-text {
            flex: 1;
            text-align: center;
        }
        .header h1 {
            font-size: 26px;
            color: #2c3e50;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .report-meta {
            font-size: 10px;
            color: #666;
        }
        .summary {
            background-color: #f8f9fa;
            padding: 15px;
            margin-bottom: 30px;
            border-left: 4px solid #2c3e50;
        }
        .summary-item {
            margin: 5px 0;
            font-size: 11px;
        }
        .incident {
            page-break-inside: avoid;
            margin-bottom: 30px;
            padding: 15px;
            background-color: #fafafa;
            border: 1px solid #ddd;
        }
        .incident:last-child {
            margin-bottom: 0;
        }
        .incident-header {
            margin-bottom: 15px;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 10px;
        }
        .incident-number {
            font-size: 10px;
            color: #666;
            margin-bottom: 5px;
        }
        .incident-title {
            font-size: 14px;
            font-weight: bold;
            color: #2c3e50;
        }
        .metadata-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .metadata-grid tr {
            width: 100%;
        }
        .metadata-item {
            background-color: white;
            padding: 10px;
            border-left: 3px solid #2c3e50;
            border: 1px solid #ddd;
            width: 33.333%;
        }
        .metadata-label {
            font-weight: bold;
            font-size: 9px;
            color: #2c3e50;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }
        .metadata-value {
            font-size: 11px;
            color: #333;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
        }
        .status-draft { background-color: #e9ecef; color: #495057; }
        .status-submitted { background-color: #cfe2ff; color: #084298; }
        .status-reviewed { background-color: #fff3cd; color: #664d03; }
        .status-approved { background-color: #d1e7dd; color: #0f5132; }
        .status-rejected { background-color: #f8d7da; color: #842029; }
        .field-group {
            margin-bottom: 12px;
        }
        .field-label {
            font-weight: bold;
            font-size: 10px;
            color: #2c3e50;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }
        .field-value {
            font-size: 11px;
            line-height: 1.5;
            white-space: pre-wrap;
            word-wrap: break-word;
            padding-left: 10px;
            border-left: 2px solid #ddd;
        }
        .reviewed-info {
            background-color: #e8f4f8;
            padding: 10px;
            margin-top: 10px;
            border-left: 3px solid #2c3e50;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="{$logoUrl}" class="logo" alt="Logo">
        <div class="header-text">
            <h1>INCIDENT REPORT</h1>
            <div class="report-meta">
                <p>Generated: {DATE}</p>
            </div>
        </div>
    </div>

    <div class="summary">
        <div class="summary-item"><strong>Total Incidents:</strong> {COUNT}</div>
        <div class="summary-item"><strong>Report Date:</strong> {DATE}</div>
    </div>

    {DETAILS}
</body>
</html>
HTML
;

        $details = '';
        $counter = 0;

        foreach ($incidents as $incident) {
            $counter++;
            $statusClass = 'status-' . $incident->status;

            $reviewedInfo = $incident->reviewer ? sprintf(
                '<div class="reviewed-info"><strong>Reviewed by:</strong> %s on %s</div>',
                htmlspecialchars($incident->reviewer->name),
                $incident->reviewed_at->format('Y-m-d H:i')
            ) : '';

            $details .= sprintf(
                '<div class="incident">
                    <div class="incident-header">
                        <div class="incident-number">Incident #%d of %d</div>
                        <div class="incident-title">%s</div>
                    </div>

                    <table class="metadata-grid">
                        <tr>
                            <td class="metadata-item">
                                <div class="metadata-label">Department</div>
                                <div class="metadata-value">%s</div>
                            </td>
                            <td class="metadata-item">
                                <div class="metadata-label">Location</div>
                                <div class="metadata-value">%s</div>
                            </td>
                            <td class="metadata-item">
                                <div class="metadata-label">Unit</div>
                                <div class="metadata-value">%s</div>
                            </td>
                        </tr>
                        <tr>
                            <td class="metadata-item">
                                <div class="metadata-label">Date & Time</div>
                                <div class="metadata-value">%s at %s</div>
                            </td>
                            <td class="metadata-item">
                                <div class="metadata-label">Reported By</div>
                                <div class="metadata-value">%s</div>
                            </td>
                            <td class="metadata-item">
                                <div class="metadata-label">Status</div>
                                <div class="metadata-value"><span class="status-badge %s">%s</span></div>
                            </td>
                        </tr>
                    </table>

                    <div class="field-group">
                        <div class="field-label">Incident Details</div>
                        <div class="field-value">%s</div>
                    </div>

                    <div class="field-group">
                        <div class="field-label">Immediate Actions Taken</div>
                        <div class="field-value">%s</div>
                    </div>

                    <div class="field-group">
                        <div class="field-label">Outcome</div>
                        <div class="field-value">%s</div>
                    </div>

                    <div class="field-group">
                        <div class="field-label">Recommendation</div>
                        <div class="field-value">%s</div>
                    </div>
                    %s
                </div>',
                $counter,
                count($incidents),
                htmlspecialchars($incident->department->name ?? 'N/A'),
                htmlspecialchars($incident->department->name ?? ''),
                htmlspecialchars($incident->location),
                htmlspecialchars($incident->unit ?? '-'),
                $incident->incident_date->format('Y-m-d'),
                $incident->incident_time,
                htmlspecialchars($incident->user->name ?? 'Unknown'),
                $statusClass,
                ucfirst($incident->status),
                htmlspecialchars($incident->incident_details),
                htmlspecialchars($incident->immediate_actions),
                htmlspecialchars($incident->outcome),
                htmlspecialchars($incident->recommendation),
                $reviewedInfo
            );
        }

        $html = str_replace('{DATE}', now()->format('Y-m-d H:i'), $html);
        $html = str_replace('{COUNT}', count($incidents), $html);
        $html = str_replace('{DETAILS}', $details, $html);

        return $html;
    }

    /**
     * Generate CSV content from incidents
     */
    private function generateCsv($incidents): string
    {
        $csv = '';

        // Header row
        $csv .= implode(',', [
            'ID',
            'Reported By',
            'Department',
            'Unit',
            'Location',
            'Date',
            'Time',
            'Incident Details',
            'Immediate Actions',
            'Outcome',
            'Recommendation',
            'Status',
            'Reviewed By',
            'Reviewed At',
            'Created At',
        ]) . "\n";

        // Data rows
        foreach ($incidents as $incident) {
            $csv .= implode(',', [
                $incident->id,
                '"' . addslashes($incident->user->name ?? '') . '"',
                '"' . addslashes($incident->department->name ?? '') . '"',
                '"' . addslashes($incident->unit ?? '') . '"',
                '"' . addslashes($incident->location) . '"',
                $incident->incident_date->format('Y-m-d'),
                $incident->incident_time,
                '"' . addslashes(str_replace(["\r", "\n"], ' ', $incident->incident_details)) . '"',
                '"' . addslashes(str_replace(["\r", "\n"], ' ', $incident->immediate_actions)) . '"',
                '"' . addslashes(str_replace(["\r", "\n"], ' ', $incident->outcome)) . '"',
                '"' . addslashes(str_replace(["\r", "\n"], ' ', $incident->recommendation)) . '"',
                $incident->status,
                '"' . addslashes($incident->reviewer?->name ?? '') . '"',
                $incident->reviewed_at?->format('Y-m-d H:i') ?? '',
                $incident->created_at->format('Y-m-d H:i'),
            ]) . "\n";
        }

        return $csv;
    }
}
