<?php

namespace App\Console\Commands;

use App\Models\BillingCycle;
use App\Models\Tenant;
use App\Services\InvoiceService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class GenerateSchoolInvoices extends Command
{
    protected $signature = 'assessment:invoice-schools {--month= : Billing month in YYYY-MM format}';

    protected $description = 'Create immutable monthly past-question invoice lines for enabled schools';

    public function handle(InvoiceService $invoices): int
    {
        $month = $this->option('month')
            ? CarbonImmutable::createFromFormat('!Y-m', (string) $this->option('month'))
            : CarbonImmutable::now()->subMonth()->startOfMonth();
        if (! $month) {
            $this->error('Invalid --month. Use YYYY-MM.');

            return self::FAILURE;
        }

        Tenant::query()->where('past_questions_enabled', true)->where('status', 'active')->each(function (Tenant $tenant) use ($month, $invoices) {
            $cycle = BillingCycle::query()->firstOrCreate([
                'tenant_id' => $tenant->id,
                'starts_on' => $month->startOfMonth()->toDateString(),
                'ends_on' => $month->endOfMonth()->toDateString(),
            ]);
            $invoice = $invoices->generate($cycle);
            $this->line("{$tenant->code}: {$invoice->total_minor} {$invoice->currency} minor units");
        });

        return self::SUCCESS;
    }
}
