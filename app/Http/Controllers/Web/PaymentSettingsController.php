<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PaymentProviderSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentSettingsController extends Controller
{
    public function edit(): View
    {
        $settings = PaymentProviderSetting::query()->firstOrNew(['provider' => 'flutterwave']);

        return view('operator.payment-settings', [
            'configured' => $settings->exists && $settings->isConfigured(),
            'mode' => $settings->mode ?: 'test',
        ]);
    }

    public function update(Request $request): RedirectResponse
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
                $settings->{$field} = $data[$field];
            }
        }
        $settings->updated_by_identity_id = $request->attributes->get('hubIdentity')->id;
        $settings->save();

        return back()->with('success', 'Flutterwave settings updated. Stored secrets remain hidden.');
    }
}
