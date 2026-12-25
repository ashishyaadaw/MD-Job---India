<?php

namespace App\Services;

use App\Models\ModerationDecision;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserModerationService
{
    public function suspend(User $user, User $actor, string $reason): void
    {
        DB::transaction(function () use ($user, $actor, $reason) {
            $user->forceFill(['status' => 'suspended', 'suspended_at' => now(), 'suspension_reason' => $reason])->save();
            // Kill every active session of the suspended user.
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->forceFill(['remember_token' => null])->save();
            $this->record($user, $actor, 'suspended', $reason);
        });
    }

    public function reactivate(User $user, User $actor, string $reason): void
    {
        DB::transaction(function () use ($user, $actor, $reason) {
            $user->forceFill(['status' => 'active', 'suspended_at' => null, 'suspension_reason' => null])->save();
            $this->record($user, $actor, 'reactivated', $reason);
        });
    }

    private function record(User $user, User $actor, string $decision, string $reason): void
    {
        ModerationDecision::create([
            'moderator_id' => $actor->id,
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->id,
            'decision' => $decision,
            'reason' => $reason,
            'created_at' => now(),
        ]);
        Audit::log('user.'.$decision, $user, ['reason' => $reason], $actor->id);
    }
}
