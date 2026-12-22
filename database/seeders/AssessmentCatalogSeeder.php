<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PriceVersion;
use Illuminate\Database\Seeder;

class AssessmentCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $plan = Plan::query()->updateOrCreate(
            ['code' => 'past-questions-monthly'],
            [
                'name' => 'Past Questions Monthly',
                'monthly_credit_limit' => (int) env('PAST_QUESTIONS_DEFAULT_CREDIT_ALLOWANCE', 100),
                'active' => true,
                'features' => ['exam_bodies' => ['WAEC', 'JAMB', 'NECO'], 'analytics' => true],
            ],
        );

        $prices = [
            'school' => (int) env('PAST_QUESTIONS_DEFAULT_SCHOOL_PRICE_NGN', 500) * 100,
            'public' => (int) env('PAST_QUESTIONS_DEFAULT_PUBLIC_PRICE_NGN', 1000) * 100,
        ];

        foreach ($prices as $audience => $amountMinor) {
            PriceVersion::query()->updateOrCreate(
                [
                    'plan_id' => $plan->id,
                    'audience' => $audience,
                    'effective_from' => '2026-01-01 00:00:00',
                ],
                [
                    'currency' => 'NGN',
                    'amount_minor' => $amountMinor,
                    'effective_to' => null,
                    'active' => true,
                ],
            );
        }
    }
}
