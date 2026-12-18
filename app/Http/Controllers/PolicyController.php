<?php

namespace App\Http\Controllers;

use App\Http\Resources\PolicyResource;
use App\Http\Resources\PolicyVersionResource;
use App\Models\Policy;
use App\Models\PolicyAttachment;
use App\Models\PolicyStatus;
use App\Models\User;
use App\Services\PolicyVisibility;
use App\Services\PolicyWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PolicyController extends Controller
{
    public function __construct(private PolicyWorkflow $workflow)
    {
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Policy::class);

        $request->validate([
            'scope' => 'nullable|in:' . implode(',', PolicyVisibility::SCOPES),
        ]);

        $user = $request->user();
        $query = Policy::with([
            'status',
            'owner',
            'department',
            'category',
            'policyType',
            'currentVersion.sponsor',
            'currentVersion.approvals.approver',
            'publishedVersion',
        ])
            ->latest();

        PolicyVisibility::apply($query, $user, $request->input('scope'));

        if ($request->filled('status')) {
            $query->whereHas('status', fn ($builder) =>
                $builder->where('slug', $request->string('status'))
            );
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        if ($request->filled('search')) {
            $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $request->string('search'));
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('policy_code', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%");
            });
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return PolicyResource::collection($query->paginate($perPage));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Policy::class);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string',
            'content' => 'nullable|string',
            'policy_code' => 'prohibited',
            'department_id' => 'nullable|exists:departments,id',
            'category_id' => 'nullable|exists:policy_categories,id',
            'policy_type_id' => 'nullable|exists:policy_types,id',
        ]);

        $draftStatus = PolicyStatus::where('slug', 'draft')->firstOrFail();

        $policy = DB::transaction(function () use ($validated, $request, $draftStatus) {
            $policy = Policy::create([
                ...$validated,
                'owner_id' => $request->user()->id,
                'status_id' => $draftStatus->id,
            ]);

            $policy->update([
                'policy_code' => $this->generatePolicyCode($policy->id),
            ]);

            $policy->auditEvents()->create([
                'actor_id' => $request->user()->id,
                'event' => 'created',
                'to_status' => 'draft',
                'metadata' => [],
            ]);

            return $policy;
        });

        return (new PolicyResource(
            $this->withPolicyRelations($policy->load(['status', 'owner', 'department', 'category', 'policyType', 'versions']))
        ))->response()->setStatusCode(201);
    }

    public function show(Policy $policy)
    {
        $this->authorize('view', $policy);

        return new PolicyResource(
            $this->withPolicyRelations($policy->load([
                'status',
                'owner',
                'department',
                'category',
                'policyType',
                'versions.sponsor',
                'versions.basedOnVersion',
                'versions.approvals.approver',
                'currentVersion.sponsor',
                'currentVersion.approvals.approver',
                'publishedVersion',
                'attachments',
                'auditEvents.actor',
            ]))
        );
    }

    public function update(Request $request, Policy $policy)
    {
        $this->authorize('update', $policy);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'summary' => 'nullable|string',
            'content' => 'nullable|string',
            'policy_code' => 'prohibited',
            'department_id' => 'nullable|exists:departments,id',
            'category_id' => 'nullable|exists:policy_categories,id',
            'policy_type_id' => 'nullable|exists:policy_types,id',
        ]);

        $policy->update($validated);

        $policy->auditEvents()->create([
            'actor_id' => $request->user()->id,
            'event' => 'updated',
            'from_status' => $policy->status?->slug,
            'to_status' => $policy->status?->slug,
            'metadata' => [],
        ]);

        return new PolicyResource(
            $this->withPolicyRelations($policy->fresh(['status', 'owner', 'department', 'category', 'policyType', 'versions']))
        );
    }

    public function startReview(Request $request, Policy $policy)
    {
        $this->authorize('startReview', $policy);

        $validated = $request->validate([
            'review_type' => 'required|in:scheduled_review,early_update',
        ]);

        $version = $this->workflow->startReview(
            $policy,
            $request->user(),
            $validated['review_type']
        );

        return response()->json([
            'policy_uuid' => $policy->uuid,
            'review_draft' => new PolicyVersionResource($version),
        ], 201);
    }

    public function updateReviewDraft(Request $request, Policy $policy)
    {
        $this->authorize('updateReviewDraft', $policy);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'summary' => 'sometimes|nullable|string',
            'content' => 'sometimes|nullable|string',
        ]);

        return response()->json([
            'policy_uuid' => $policy->uuid,
            'review_draft' => new PolicyVersionResource($this->workflow->updateReviewDraft(
                $policy,
                $request->user(),
                $validated
            )),
        ]);
    }

    public function dueForReview(Request $request)
    {
        $this->authorize('viewAny', Policy::class);

        $user = $request->user();

        $query = Policy::with(['status', 'owner', 'department', 'category', 'policyType', 'currentVersion.sponsor', 'currentVersion.approvals.approver', 'publishedVersion'])
            ->whereNotNull('review_date')
            ->where('review_date', '<=', now()->addDays(30)->toDateString())
            ->whereHas('status', fn ($builder) =>
                $builder->whereIn('slug', ['published', 'review_due'])
            )
            ->latest('review_date');

        PolicyVisibility::apply($query, $user);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return PolicyResource::collection($query->paginate($perPage));
    }

    public function eligibleSponsors(Request $request)
    {
        $this->authorize('viewAny', Policy::class);

        $sponsors = User::query()
            ->whereHas('userRole', fn ($query) => $query->where('name', 'sponsor'))
            ->select('users.id', 'users.name', 'users.email')
            ->orderBy('users.name')
            ->get();

        return response()->json($sponsors);
    }

    public function destroy(Policy $policy)
    {
        $this->authorize('delete', $policy);
        $policy->delete();

        return response()->json(null, 204);
    }

    public function submit(Request $request, Policy $policy)
    {
        $this->authorize('submit', $policy);

        $validated = $request->validate([
            'sponsor_id' => 'required|integer|exists:users,id',
        ]);
        $sponsor = User::findOrFail($validated['sponsor_id']);

        return new PolicyResource($this->withPolicyRelations(
            $this->workflow->submit($policy, $request->user(), $sponsor)
        ));
    }

    public function approve(Request $request, Policy $policy)
    {
        $this->authorize('approve', $policy);

        $validated = $request->validate([
            'comments' => 'nullable|string',
        ]);

        return new PolicyResource($this->withPolicyRelations(
            $this->workflow->approve($policy, $request->user(), $validated['comments'] ?? null)
        ));
    }

    public function requestRevision(Request $request, Policy $policy)
    {
        $this->authorize('requestRevision', $policy);

        $validated = $request->validate([
            'comments' => 'required|string',
        ]);

        return new PolicyResource($this->withPolicyRelations(
            $this->workflow->requestRevision($policy, $request->user(), $validated['comments'])
        ));
    }

    public function reject(Request $request, Policy $policy)
    {
        $this->authorize('reject', $policy);

        $validated = $request->validate([
            'comments' => 'required|string',
        ]);

        return new PolicyResource($this->withPolicyRelations(
            $this->workflow->reject($policy, $request->user(), $validated['comments'])
        ));
    }

    public function publish(Request $request, Policy $policy)
    {
        $this->authorize('publish', $policy);

        $validated = $request->validate([
            'effective_date' => 'nullable|date',
            'review_date' => 'nullable|date|after_or_equal:effective_date',
        ]);

        return new PolicyResource($this->withPolicyRelations(
            $this->workflow->publish(
                $policy,
                $request->user(),
                $validated['effective_date'] ?? null,
                $validated['review_date'] ?? null
            )
        ));
    }

    public function archive(Request $request, Policy $policy)
    {
        $this->authorize('archive', $policy);
        return new PolicyResource($this->withPolicyRelations(
            $this->workflow->archive($policy, $request->user())
        ));
    }

    public function history(Policy $policy)
    {
        $this->authorize('view', $policy);

        return response()->json([
            'versions' => $policy->versions()->with([
                'submitter',
                'sponsor',
                'basedOnVersion',
                'approvals.approver',
            ])->get(),
            'audit_events' => $policy->auditEvents()->with('actor')->get(),
        ]);
    }

    public function storeAttachment(Request $request, Policy $policy)
    {
        $currentVersion = $policy->currentVersion;
        if (in_array($policy->status?->slug, [
            'published',
            'review_due',
            'revision_requested',
        ], true) && $currentVersion?->review_type !== null) {
            $this->authorize('updateReviewDraft', $policy);
        } else {
            $this->authorize('update', $policy);
        }

        $validated = $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx|max:20480',
        ]);

        if ($policy->status?->slug === 'revision_requested'
            && $currentVersion?->review_type !== null
            && $currentVersion->submitted_at !== null) {
            $this->workflow->updateReviewDraft($policy, $request->user(), []);
        }

        $file = $validated['file'];
        $path = $file->store("policies/{$policy->uuid}", 'private');

        try {
            $version = $policy->versions()->latest('version_number')->first();
            $attachment = $policy->attachments()->create([
                'policy_version_id' => $version?->id,
                'uploaded_by' => $request->user()->id,
                'name' => $file->getClientOriginalName(),
                'disk' => 'private',
                'path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
        } catch (Throwable $exception) {
            try {
                if (! Storage::disk('private')->delete($path)) {
                    report(new RuntimeException(
                        "Failed to clean up policy attachment file [{$path}] after its database insert failed."
                    ));
                }
            } catch (Throwable $cleanupException) {
                report($cleanupException);
            }

            throw $exception;
        }

        return response()->json($attachment, 201);
    }

    public function downloadAttachment(Request $request, Policy $policy, PolicyAttachment $attachment)
    {
        $this->authorize('view', $policy);

        abort_if($attachment->policy_id !== $policy->id, 404);

        if ($request->boolean('inline')) {
            return Storage::disk($attachment->disk)->response(
                $attachment->path,
                $attachment->name,
                ['Content-Disposition' => 'inline; filename="' . $attachment->name . '"']
            );
        }

        return Storage::disk($attachment->disk)->download(
            $attachment->path,
            $attachment->name
        );
    }

    private function withPolicyRelations(Policy $policy): Policy
    {
        return $policy->loadMissing([
            'status',
            'owner',
            'department',
            'category',
            'policyType',
            'currentVersion.sponsor',
            'currentVersion.approvals.approver',
            'publishedVersion',
        ]);
    }

    private function generatePolicyCode(int $policyId): string
    {
        return 'POL-' . str_pad((string) $policyId, 5, '0', STR_PAD_LEFT);
    }
}
