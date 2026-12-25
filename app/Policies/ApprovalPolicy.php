<?php

namespace App\Policies;

use App\Domains\Identity\ApprovalRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ApprovalPolicy
{
    public function decide(User $user, ApprovalRequest $approval): Response
    {
        if (! $user->is_active || $user->role !== 'MANAGER'
            || $user->outlet_id !== $approval->getAttribute('outlet_id')) {
            return Response::deny();
        }

        return $user->getKey() === $approval->getAttribute('requested_by')
            ? Response::deny('SELF_APPROVAL_FORBIDDEN')
            : Response::allow();
    }
}
