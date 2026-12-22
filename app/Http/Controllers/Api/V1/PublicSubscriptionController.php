<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PublicSubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublicSubscriptionController extends Controller
{
    public function initialize(Request $request, PublicSubscriptionService $subscriptions): JsonResponse
    {
        $intent = $subscriptions->initialize($request->attributes->get('hubIdentity'), $request->header('Idempotency-Key'));

        return response()->json(['data' => ['reference' => $intent->reference, 'checkout_url' => $intent->authorization_url]], 201);
    }

    public function webhook(Request $request, PublicSubscriptionService $subscriptions): Response
    {
        $subscriptions->processWebhook((string) $request->header('verif-hash'), $request->getContent());

        return response('', 200);
    }
}
