<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Assignment;

class AssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Assignment $assignment): bool
    {
        if ($user->isSuperAdmin() || $user->isAdminProgram() || $user->isPimpinan() || $user->isPetugasKesehatan()) {
            return true;
        }

        return $user->asnProfile && $assignment->asn_profile_id === $user->asnProfile->id;
    }

    public function update(User $user, Assignment $assignment): bool
    {
        if ($user->isSuperAdmin() || $user->isAdminProgram()) {
            return true;
        }

        return $user->asnProfile && $assignment->asn_profile_id === $user->asnProfile->id;
    }

    public function delete(User $user, Assignment $assignment): bool
    {
        return $user->isSuperAdmin() || $user->isAdminProgram();
    }
}
