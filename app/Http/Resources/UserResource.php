<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'user_role_id' => $this->user_role_id,
            'department_id' => $this->department_id,
            'user_role' => $this->whenLoaded('userRole', fn () => $this->userRole ? [
                'id' => $this->userRole->id,
                'name' => $this->userRole->name,
                'is_admin' => (bool) $this->userRole->is_admin,
            ] : null),
            'department' => $this->whenLoaded('department', fn () => $this->department ? [
                'id' => $this->department->id,
                'name' => $this->department->name,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
