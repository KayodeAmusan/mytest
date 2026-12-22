<?php

namespace App\Services;

use App\Models\BillingCycle;
use App\Models\Entitlement;
use App\Models\InvoiceLine;
use App\Models\TenantInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvoiceService
{
    public function generate(BillingCycle $cycle): TenantInvoice
    {
        return DB::transaction(function () use ($cycle) {
            $invoice = TenantInvoice::query()->firstOrCreate(
                ['tenant_id' => $cycle->tenant_id, 'billing_cycle_id' => $cycle->id],
                ['public_id' => (string) Str::uuid(), 'currency' => 'NGN']
            );

            $entitlements = Entitlement::query()
                ->with('priceVersion')
                ->where('tenant_id', $cycle->tenant_id)
                ->where('starts_at', '<=', $cycle->ends_on->endOfDay())
                ->where('ends_at', '>=', $cycle->starts_on->startOfDay())
                ->get();

            foreach ($entitlements as $entitlement) {
                $price = $entitlement->priceVersion;
                InvoiceLine::query()->firstOrCreate(
                    ['tenant_invoice_id' => $invoice->id, 'entitlement_id' => $entitlement->id],
                    [
                        'learner_identity_id' => $entitlement->learner_identity_id,
                        'description' => 'Past Questions monthly learner access',
                        'quantity' => 1,
                        'unit_amount_minor' => $price->amount_minor,
                        'total_minor' => $price->amount_minor,
                        'price_snapshot' => ['price_version_id' => $price->id, 'currency' => $price->currency, 'amount_minor' => $price->amount_minor],
                    ]
                );
            }

            $invoice->update(['total_minor' => InvoiceLine::query()->where('tenant_invoice_id', $invoice->id)->sum('total_minor')]);

            return $invoice->refresh();
        });
    }
}
