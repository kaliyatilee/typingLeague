<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Domain\Settings\SettingsStore;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * AdSense for the website and AdMob IDs for the mobile apps.
 */
class AdsSettingsController extends Controller
{
    private const KEYS = [
        'adsense.enabled', 'adsense.client_id', 'adsense.slot_id',
        'admob.enabled',
        'admob.android_app_id', 'admob.android_banner', 'admob.android_interstitial', 'admob.android_rewarded',
        'admob.ios_app_id', 'admob.ios_banner', 'admob.ios_interstitial', 'admob.ios_rewarded',
    ];

    public function show(SettingsStore $settings): Response
    {
        return Inertia::render('admin/settings/ads', [
            'settings' => $settings->describe(self::KEYS),
            'mobileConfigUrl' => route('mobile.config'),
        ]);
    }

    public function update(Request $request, SettingsStore $settings): RedirectResponse
    {
        // AdSense: ca-pub-0000000000000000 and a numeric slot.
        // AdMob: app IDs ca-app-pub-…~…, ad unit IDs ca-app-pub-…/….
        $appId = ['nullable', 'string', 'max:60', 'regex:/^ca-app-pub-\d{10,20}~\d{6,12}$/'];
        $unitId = ['nullable', 'string', 'max:60', 'regex:/^ca-app-pub-\d{10,20}\/\d{6,12}$/'];

        $data = $request->validate([
            'adsense_enabled' => ['boolean'],
            'adsense_client_id' => ['nullable', 'required_if:adsense_enabled,true,1', 'string', 'regex:/^ca-pub-\d{10,20}$/'],
            'adsense_slot_id' => ['nullable', 'required_if:adsense_enabled,true,1', 'string', 'regex:/^\d{6,12}$/'],
            'admob_enabled' => ['boolean'],
            'admob_android_app_id' => $appId,
            'admob_android_banner' => $unitId,
            'admob_android_interstitial' => $unitId,
            'admob_android_rewarded' => $unitId,
            'admob_ios_app_id' => $appId,
            'admob_ios_banner' => $unitId,
            'admob_ios_interstitial' => $unitId,
            'admob_ios_rewarded' => $unitId,
        ], [
            'adsense_client_id.regex' => 'An AdSense publisher ID looks like ca-pub-1234567890123456.',
            'adsense_slot_id.regex' => 'An ad slot ID is a number, e.g. 1234567890.',
            '*.regex' => 'Use the ID exactly as AdMob shows it (app IDs contain "~", ad unit IDs contain "/").',
        ]);

        /** @var User $owner */
        $owner = $request->user();

        $values = [];

        foreach (self::KEYS as $key) {
            $field = str_replace('.', '_', $key);
            $values[$key] = str_ends_with($key, 'enabled') ? (bool) ($data[$field] ?? false) : ($data[$field] ?? null);
        }

        $settings->save($values, $owner);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ad settings saved.']);

        return back();
    }
}
