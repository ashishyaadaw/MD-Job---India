<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\OtpChallenge;
use Illuminate\Console\Command;

/** Data-retention housekeeping, scheduled daily. */
class PruneData extends Command
{
    protected $signature = 'mdjob:prune';

    protected $description = 'Delete expired OTP challenges and stop CV sharing on long-closed applications';

    public function handle(): int
    {
        $otp = OtpChallenge::where('expires_at', '<', now()->subDays((int) config('mdjob.retention.otp_days')))->delete();

        $cv = Application::where('share_cv', true)
            ->whereIn('status', ['rejected', 'closed', 'hired', 'withdrawn'])
            ->where('status_changed_at', '<', now()->subDays((int) config('mdjob.retention.closed_application_cv_share_days')))
            ->update(['share_cv' => false]);

        $this->info("Pruned {$otp} OTP challenge(s); revoked CV sharing on {$cv} closed application(s).");

        return self::SUCCESS;
    }
}
