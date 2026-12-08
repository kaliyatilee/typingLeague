<?php

namespace Tests\Feature\Admin;

use App\Domain\Billing\Checkout;
use App\Enums\RoleName;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OwnerSettingsTest extends TestCase
{
    use RefreshDatabase;

    /** Acting as an Owner who confirmed their password just now. */
    private function owner(): User
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);

        return $owner;
    }

    public function test_only_owners_reach_settings_and_they_must_confirm_their_password()
    {
        $admin = User::factory()->withRole(RoleName::Admin)->create();

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.settings.plans'))->assertForbidden();

        $owner = User::factory()->owner()->create();
        $this->flushSession();
        $this->actingAs($owner)->get(route('admin.settings.payments'))->assertRedirect(route('password.confirm'));

        $this->owner();
        foreach (['admin.settings', 'admin.settings.payments', 'admin.settings.ads', 'admin.settings.plans'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_the_owner_menu_shows_settings()
    {
        $owner = User::factory()->owner()->create();

        $titles = array_column($this->actingAs($owner)->get(route('admin.dashboard'))->viewData('page')['props']['navigation'], 'title');

        $this->assertContains('Settings', $titles);
    }

    public function test_payment_keys_are_encrypted_never_shown_and_used_by_checkout()
    {
        $this->owner();

        $this->put(route('admin.settings.payments.update'), [
            'gateway' => 'paypal',
            'paypal_client_id' => 'client-abc',
            'paypal_secret' => 'super-secret-9876',
            'paypal_mode' => 'live',
        ])->assertRedirect();

        $stored = Setting::query()->where('key', 'paypal.secret')->firstOrFail();
        $this->assertTrue($stored->is_secret);
        $this->assertStringNotContainsString('super-secret', (string) $stored->value);

        $page = $this->get(route('admin.settings.payments'))->assertOk();
        $this->assertStringNotContainsString('super-secret-9876', $page->getContent());
        $settings = $page->viewData('page')['props']['settings'];
        $this->assertSame(['source' => 'saved', 'value' => null, 'hint' => '••••9876'], $settings['paypal.secret']);
        $this->assertSame('client-abc', $settings['paypal.client_id']['value']);
        $this->assertSame('live', $settings['paypal.mode']['value']);

        $this->assertContains('paypal', app(Checkout::class)->availableGateways());
        $this->assertSame('live', config('keymaster.payments.paypal.mode'));

        // Leaving the secret blank keeps it.
        $this->put(route('admin.settings.payments.update'), ['gateway' => 'paypal', 'paypal_client_id' => 'client-xyz', 'paypal_secret' => '', 'paypal_mode' => 'live']);
        $this->assertSame('••••9876', $this->get(route('admin.settings.payments'))->viewData('page')['props']['settings']['paypal.secret']['hint']);

        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.updated']);
        $this->assertSame(0, DB::table('audit_logs')->where('new_values', 'like', '%super-secret%')->count());
    }

    public function test_removing_saved_keys_falls_back_to_env()
    {
        config(['keymaster.payments.paynow' => ['integration_id' => null, 'integration_key' => null]]);
        $this->owner();

        $this->put(route('admin.settings.payments.update'), ['gateway' => 'paynow', 'paynow_integration_id' => '12345', 'paynow_integration_key' => 'key-1111'])->assertRedirect();
        $this->assertContains('paynow', app(Checkout::class)->availableGateways());

        $this->delete(route('admin.settings.payments.destroy', 'paynow'))->assertRedirect();
        $this->assertSame(0, Setting::query()->where('key', 'like', 'paynow.%')->count());
    }

    public function test_paypal_keys_can_be_tested()
    {
        Http::fake(['https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['error' => 'invalid_client'], 401)]);
        $this->owner();
        $this->put(route('admin.settings.payments.update'), ['gateway' => 'paypal', 'paypal_client_id' => 'bad', 'paypal_secret' => 'bad', 'paypal_mode' => 'sandbox']);

        $this->post(route('admin.settings.payments.test-paypal'))->assertSessionHasErrors('paypal');
    }

    public function test_ads_settings_validate_ids_and_feed_the_mobile_config()
    {
        $this->owner();

        $this->put(route('admin.settings.ads.update'), ['adsense_enabled' => 1, 'adsense_client_id' => 'pub-123', 'adsense_slot_id' => 'abc'])
            ->assertSessionHasErrors(['adsense_client_id', 'adsense_slot_id']);

        $this->put(route('admin.settings.ads.update'), [
            'adsense_enabled' => 1,
            'adsense_client_id' => 'ca-pub-1234567890123456',
            'adsense_slot_id' => '1234567890',
            'admob_enabled' => 1,
            'admob_android_app_id' => 'ca-app-pub-1234567890123456~1234567890',
            'admob_android_banner' => 'ca-app-pub-1234567890123456/1234567890',
        ])->assertSessionHasNoErrors();

        $this->assertTrue((bool) config('keymaster.ads.enabled'));

        $this->app['auth']->guard('web')->logout();
        $this->getJson(route('mobile.config'))
            ->assertOk()
            ->assertJsonPath('admob.enabled', true)
            ->assertJsonPath('admob.android.app_id', 'ca-app-pub-1234567890123456~1234567890')
            ->assertJsonPath('admob.android.banner', 'ca-app-pub-1234567890123456/1234567890')
            ->assertJsonPath('admob.ios.banner', null);
    }

    public function test_certificate_price_can_be_changed()
    {
        $this->owner();

        $this->put(route('admin.settings.general'), ['certificate_price' => '4.50', 'certificate_min_accuracy' => 90])->assertRedirect();

        $this->get(route('pages.pricing'))->assertInertia(fn ($p) => $p->where('certificatePriceCents', 450));
    }

    public function test_the_first_admin_becomes_owner_when_roles_are_seeded()
    {
        $first = User::factory()->withRole(RoleName::Admin)->create();
        $second = User::factory()->withRole(RoleName::Admin)->create();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertTrue($first->fresh()->hasRole(RoleName::Owner));
        $this->assertFalse($second->fresh()->hasRole(RoleName::Owner));

        $this->artisan('keymaster:make-owner', ['username' => $second->username])->assertSuccessful();
        $this->assertTrue($second->fresh()->hasRole(RoleName::Owner));

        $student = User::factory()->create();
        $this->artisan('keymaster:make-owner', ['username' => $student->username])->assertFailed();
    }
}
