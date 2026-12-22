<?php

namespace App\Console\Commands;

use App\Models\Entitlement;
use Illuminate\Console\Command;

class ExpireAssessmentEntitlements extends Command
{
    protected $signature = 'assessment:expire-entitlements';

    protected $description = 'Mark elapsed assessment entitlements as expired';

    public function handle(): int
    {
        $count = Entitlement::query()
            ->where('status', 'active')
            ->where('ends_at', '<=', now())
            ->update(['status' => 'expired', 'updated_at' => now()]);

        $this->info("Expired {$count} entitlement(s).");

        return self::SUCCESS;
    }
}
