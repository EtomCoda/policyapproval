<?php

namespace App\Policies;

use App\Models\Incident;
use App\Models\User;

class IncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->userRole && $user->userRole->name !== 'user';
    }

    public function view(User $user, Incident $incident): bool
    {
        // Own incident
        if ($incident->user_id === $user->id) {
            return true;
        }

        // Same department
        if ($incident->department_id === $user->department_id) {
            return true;
        }

        // Super-admin sees all
        if ($user->userRole && $user->userRole->name === 'super-admin') {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->userRole && $user->userRole->name !== 'user';
    }

    public function update(User $user, Incident $incident): bool
    {
        // Owner can edit if draft
        if ($incident->user_id === $user->id && $incident->status === 'draft') {
            return true;
        }

        // HOD can edit (user is in hod_id array of incident's department)
        $dept = $incident->department;
        if ($dept && $dept->hod_id && is_array($dept->hod_id) && in_array($user->id, $dept->hod_id)) {
            return true;
        }

        // Admin/super-admin in same department can edit
        if (
            $incident->department_id === $user->department_id &&
            $user->userRole &&
            in_array($user->userRole->name, ['admin', 'super-admin'])
        ) {
            return true;
        }

        // Super-admin can edit anything
        if ($user->userRole && $user->userRole->name === 'super-admin') {
            return true;
        }

        return false;
    }

    public function delete(User $user, Incident $incident): bool
    {
        // Owner can delete if draft
        if ($incident->user_id === $user->id && $incident->status === 'draft') {
            return true;
        }

        // Super-admin can delete
        if ($user->userRole && $user->userRole->name === 'super-admin') {
            return true;
        }

        return false;
    }

    public function approve(User $user, Incident $incident): bool
    {
        // HOD of incident's department
        $dept = $incident->department;
        if ($dept && $dept->hod_id && is_array($dept->hod_id) && in_array($user->id, $dept->hod_id)) {
            return true;
        }

        // Admin/super-admin in same department
        if (
            $incident->department_id === $user->department_id &&
            $user->userRole &&
            in_array($user->userRole->name, ['admin', 'super-admin'])
        ) {
            return true;
        }

        // Super-admin
        if ($user->userRole && $user->userRole->name === 'super-admin') {
            return true;
        }

        return false;
    }

    public function reject(User $user, Incident $incident): bool
    {
        return $this->approve($user, $incident);
    }
}
