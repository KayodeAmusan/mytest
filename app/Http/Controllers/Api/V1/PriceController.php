<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PriceVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PriceController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'plan_code' => ['required', 'string', 'max:64', 'alpha_dash'],
            'plan_name' => ['required', 'string', 'max:160'],
            'audience' => ['required', Rule::in(['school', 'public'])],
            'currency' => ['required', 'string', 'size:3'],
            'amount_minor' => ['required', 'integer', 'min:1'],
            'monthly_credit_limit' => ['required', 'integer', 'min:5', 'max:100000'],
            'effective_from' => ['required', 'date'],
        ]);

        $price = DB::transaction(function () use ($data) {
            $plan = Plan::query()->updateOrCreate(
                ['code' => $data['plan_code']],
                ['name' => $data['plan_name'], 'monthly_credit_limit' => $data['monthly_credit_limit'], 'active' => true]
            );
            PriceVersion::query()
                ->where('plan_id', $plan->id)
                ->where('audience', $data['audience'])
                ->where('active', true)
                ->update(['active' => false, 'effective_to' => $data['effective_from']]);

            return PriceVersion::query()->create([
                'plan_id' => $plan->id,
                'audience' => $data['audience'],
                'currency' => strtoupper($data['currency']),
                'amount_minor' => $data['amount_minor'],
                'effective_from' => $data['effective_from'],
                'active' => true,
            ]);
        });

        return response()->json(['data' => $price], 201);
    }
}
