<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Domain\Billing\Gateways\GatewayException;
use App\Domain\Billing\Gateways\PayPalGateway;
use App\Domain\Settings\SettingsStore;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * PayPal and Paynow keys. Secrets are write-only: the page shows whether
 * one is set and its last 4 characters, never the value.
 */
class PaymentSettingsController extends Controller
{
    private const KEYS = [
        'paypal' => ['paypal.client_id', 'paypal.secret', 'paypal.mode'],
        'paynow' => ['paynow.integration_id', 'paynow.integration_key'],
    ];

    public function show(SettingsStore $settings): Response
    {
        return Inertia::render('admin/settings/payments', [
            'settings' => $settings->describe([...self::KEYS['paypal'], ...self::KEYS['paynow']]),
            'urls' => [
                'paynowResult' => url('billing/paynow/{payment}/result'),
                'paypalReturn' => url('billing/paypal/{payment}/return'),
            ],
        ]);
    }

    public function update(Request $request, SettingsStore $settings): RedirectResponse
    {
        $data = $request->validate([
            'gateway' => ['required', Rule::in(['paypal', 'paynow'])],
            'paypal_client_id' => ['nullable', 'string', 'max:200'],
            'paypal_secret' => ['nullable', 'string', 'max:200'],
            'paypal_mode' => ['required_if:gateway,paypal', 'nullable', Rule::in(['sandbox', 'live'])],
            'paynow_integration_id' => ['nullable', 'string', 'max:50', 'regex:/^[0-9]+$/'],
            'paynow_integration_key' => ['nullable', 'string', 'max:200'],
        ], ['paynow_integration_id.regex' => 'The Paynow integration ID is a number.']);

        /** @var User $owner */
        $owner = $request->user();

        $values = $data['gateway'] === 'paypal'
            ? ['paypal.client_id' => $data['paypal_client_id'] ?? null, 'paypal.secret' => $data['paypal_secret'] ?? null, 'paypal.mode' => $data['paypal_mode'] ?? 'sandbox']
            : ['paynow.integration_id' => $data['paynow_integration_id'] ?? null, 'paynow.integration_key' => $data['paynow_integration_key'] ?? null];

        $settings->save($values, $owner);

        Inertia::flash('toast', ['type' => 'success', 'message' => ($data['gateway'] === 'paypal' ? 'PayPal' : 'Paynow').' settings saved.']);

        return back();
    }

    /** Removes saved keys; the .env values (if any) apply again. */
    public function destroy(Request $request, string $gateway, SettingsStore $settings): RedirectResponse
    {
        abort_unless(isset(self::KEYS[$gateway]), 404);

        /** @var User $owner */
        $owner = $request->user();
        $settings->forget(self::KEYS[$gateway], $owner);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Saved keys removed. Values from the server .env file apply, if set.']);

        return back();
    }

    public function testPayPal(PayPalGateway $paypal): RedirectResponse
    {
        if (! $paypal->isConfigured()) {
            throw ValidationException::withMessages(['paypal' => 'Enter the PayPal client ID and secret first.']);
        }

        try {
            $paypal->verifyCredentials();
        } catch (GatewayException) {
            throw ValidationException::withMessages(['paypal' => 'PayPal rejected these keys. Check the client ID, secret and mode (sandbox keys only work in sandbox).']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'PayPal accepted the keys.']);

        return back();
    }
}
