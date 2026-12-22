<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\TenantClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProvisionSchoolTenant extends Command
{
    protected $signature = 'assessment:provision-school
        {code : Stable school code used by the portal}
        {name : Display name of the school}
        {--seat-cap= : Optional maximum active learners per month}
        {--enable : Enable past questions for the tenant immediately}';

    protected $description = 'Provision a school tenant and one signed-launch client';

    public function handle(): int
    {
        $code = Str::lower(trim((string) $this->argument('code')));

        if (! preg_match('/^[a-z0-9][a-z0-9_-]{1,63}$/', $code)) {
            $this->error('The code must be 2-64 lowercase letters, numbers, underscores, or hyphens.');

            return self::FAILURE;
        }

        $seatCap = $this->option('seat-cap');
        if ($seatCap !== null && (filter_var($seatCap, FILTER_VALIDATE_INT) === false || (int) $seatCap < 1)) {
            $this->error('The seat cap must be a positive integer.');

            return self::FAILURE;
        }

        if (Tenant::query()->where('code', $code)->exists()) {
            $this->error("Tenant {$code} already exists. No secret was changed.");

            return self::FAILURE;
        }

        $secret = Str::random(64);
        $keyId = $code.'-'.Str::lower(Str::random(12));

        DB::transaction(function () use ($code, $seatCap, $secret, $keyId): void {
            $tenant = Tenant::query()->create([
                'uuid' => (string) Str::uuid(),
                'code' => $code,
                'name' => trim((string) $this->argument('name')),
                'status' => 'active',
                'past_questions_enabled' => (bool) $this->option('enable'),
                'monthly_seat_cap' => $seatCap === null ? null : (int) $seatCap,
                'settings' => [],
            ]);

            TenantClient::query()->create([
                'tenant_id' => $tenant->id,
                'key_id' => $keyId,
                'signing_secret' => $secret,
            ]);
        });

        $this->warn('Store the secret in the school portal secret store now. It will not be shown again.');
        $this->table(['Setting', 'Value'], [
            ['TUTORIAL_HUB_TENANT_CODE', $code],
            ['TUTORIAL_HUB_CLIENT_ID', $keyId],
            ['TUTORIAL_HUB_SIGNING_SECRET', $secret],
        ]);

        return self::SUCCESS;
    }
}
