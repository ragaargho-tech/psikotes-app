<?php

namespace App\Policies;

use App\Models\TestParticipant;
use App\Models\User;

class TestParticipantPolicy
{
    /** Operator, skorer, dan admin boleh mengisi hasil selama peserta masih berstatus draf. */
    public function isiHasil(User $user, TestParticipant $participant): bool
    {
        return $user->hasAnyRole(['operator', 'skorer', 'admin'])
            && $participant->status === TestParticipant::STATUS_DRAF;
    }
}
