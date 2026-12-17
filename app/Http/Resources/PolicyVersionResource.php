<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PolicyVersionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'version_number' => $this->version_number,
            'title' => $this->title,
            'summary' => $this->summary,
            'content' => $this->content,
            'change_summary' => $this->change_summary,
            'review_type' => $this->review_type,
            'based_on_version_id' => $this->based_on_version_id,
            'submitted_by' => $this->submitted_by,
            'sponsor_id' => $this->sponsor_id,
            'sponsor' => $this->whenLoaded('sponsor', fn () => $this->sponsor ? [
                'id' => $this->sponsor->id,
                'name' => $this->sponsor->name,
                'email' => $this->sponsor->email,
            ] : null),
            'submitted_at' => $this->submitted_at,
            'published_at' => $this->published_at,
            'approvals' => $this->whenLoaded('approvals', fn () => $this->approvals->map(fn ($approval) => [
                'id' => $approval->id,
                'stage' => $approval->stage,
                'decision' => $approval->decision,
                'comments' => $approval->comments,
                'decided_at' => $approval->decided_at,
                'approver' => $approval->relationLoaded('approver') && $approval->approver ? [
                    'id' => $approval->approver->id,
                    'name' => $approval->approver->name,
                    'email' => $approval->approver->email,
                ] : ['id' => $approval->approver_id],
            ])),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
