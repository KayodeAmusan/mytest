<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AssessmentProviderSetting;
use App\Models\PaymentProviderSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IntegrationSettingsController extends Controller
{
    public function edit(): View
    {
        $flutterwave = PaymentProviderSetting::query()->firstOrNew(['provider' => 'flutterwave']);
        $aloc = AssessmentProviderSetting::query()->firstOrNew([
            'provider' => 'aloc',
            'base_url' => (string) config('assessment.aloc.base_url'),
        ]);

        return view('operator.integrations', [
            'flutterwave' => [
                'configured' => $flutterwave->exists && $flutterwave->isConfigured(),
                'mode' => $flutterwave->mode ?: 'test',
                'updated_at' => $flutterwave->updated_at?->diffForHumans(),
            ],
            'aloc' => [
                'configured' => $aloc->exists ? $aloc->isConfigured() : filled(config('assessment.aloc.api_key')),
                'enabled' => $aloc->exists ? (bool) $aloc->enabled : (bool) config('assessment.aloc.enabled'),
                'base_url' => $aloc->base_url ?: (string) config('assessment.aloc.base_url'),
                'updated_at' => $aloc->updated_at?->diffForHumans(),
            ],
        ]);
    }

    public function updateFlutterwave(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:test,live'],
            'public_key' => ['nullable', 'string', 'min:12', 'max:1000'],
            'secret_key' => ['nullable', 'string', 'min:12', 'max:1000'],
            'webhook_secret' => ['nullable', 'string', 'min:16', 'max:1000'],
        ]);
        $settings = PaymentProviderSetting::query()->firstOrNew(['provider' => 'flutterwave']);
        $settings->mode = $data['mode'];
        foreach (['public_key', 'secret_key', 'webhook_secret'] as $field) {
            if (filled($data[$field] ?? null)) {
                $settings->{$field} = trim($data[$field]);
            }
        }
        $settings->updated_by_identity_id = $request->attributes->get('hubIdentity')->id;
        $settings->save();

        return back()->with('success', 'Flutterwave configuration saved securely. Existing hidden values were preserved.');
    }

    public function updateAloc(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'base_url' => ['required', 'url:http,https', 'max:500'],
            'api_key' => ['nullable', 'string', 'min:16', 'max:2000'],
            'enabled' => ['nullable', 'boolean'],
        ]);
        $settings = AssessmentProviderSetting::query()->firstOrNew(['provider' => 'aloc']);
        $settings->base_url = rtrim($data['base_url'], '/');
        if (filled($data['api_key'] ?? null)) {
            $settings->api_key = trim($data['api_key']);
        }
        $settings->enabled = $request->boolean('enabled');
        $settings->updated_by_identity_id = $request->attributes->get('hubIdentity')->id;
        $settings->save();

        return back()->with('success', 'ALOC configuration saved securely. New practice sessions will use it immediately.');
    }
}
