<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Domain\Billing\Checkout;
use App\Domain\Settings\SettingsStore;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Owner-only settings overview and general settings (certificates).
 */
class SettingsController extends Controller
{
    public function index(SettingsStore $settings, Checkout $checkout): Response
    {
        $described = $settings->describe(['certificates.price_cents', 'certificates.min_accuracy', 'adsense.enabled', 'admob.enabled']);

        return Inertia::render('admin/settings/index', [
            'general' => [
                'certificatePrice' => number_format(((int) $described['certificates.price_cents']['value']) / 100, 2, '.', ''),
                'certificateMinAccuracy' => (int) $described['certificates.min_accuracy']['value'],
            ],
            'status' => [
                'gateways' => $checkout->availableGateways(),
                'activePlans' => Plan::query()->where('is_active', true)->where('is_free', false)->count(),
                'adsense' => (bool) $described['adsense.enabled']['value'],
                'admob' => (bool) $described['admob.enabled']['value'],
            ],
        ]);
    }

    public function updateGeneral(Request $request, SettingsStore $settings): RedirectResponse
    {
        $data = $request->validate([
            'certificate_price' => ['required', 'numeric', 'min:0', 'max:1000'],
            'certificate_min_accuracy' => ['required', 'integer', 'min:50', 'max:100'],
        ]);

        /** @var User $owner */
        $owner = $request->user();

        $settings->save([
            'certificates.price_cents' => (int) round(((float) $data['certificate_price']) * 100),
            'certificates.min_accuracy' => (int) $data['certificate_min_accuracy'],
        ], $owner);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Settings saved.']);

        return back();
    }
}
