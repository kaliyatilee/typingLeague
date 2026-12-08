<?php

namespace App\Domain\Settings;

use App\Domain\Admin\AuditLogger;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Settings an Owner can change in the admin area. Each one maps to a
 * config value; a saved value overrides .env, and removing it falls back
 * to .env again. Secrets are encrypted at rest and never sent back to the
 * browser (only whether they are set, and their last 4 characters).
 */
class SettingsStore
{
    private const CACHE_KEY = 'settings:all';

    /**
     * key => [config path, type, secret]
     * Types: string, bool, int, enum:a|b
     *
     * @var array<string, array{0: string, 1: string, 2: bool}>
     */
    public const DEFINITIONS = [
        'paypal.client_id' => ['keymaster.payments.paypal.client_id', 'string', false],
        'paypal.secret' => ['keymaster.payments.paypal.secret', 'string', true],
        'paypal.mode' => ['keymaster.payments.paypal.mode', 'enum:sandbox|live', false],
        'paynow.integration_id' => ['keymaster.payments.paynow.integration_id', 'string', false],
        'paynow.integration_key' => ['keymaster.payments.paynow.integration_key', 'string', true],

        'adsense.enabled' => ['keymaster.ads.enabled', 'bool', false],
        'adsense.client_id' => ['keymaster.ads.client_id', 'string', false],
        'adsense.slot_id' => ['keymaster.ads.slot_id', 'string', false],

        'admob.enabled' => ['keymaster.admob.enabled', 'bool', false],
        'admob.android_app_id' => ['keymaster.admob.android.app_id', 'string', false],
        'admob.android_banner' => ['keymaster.admob.android.banner', 'string', false],
        'admob.android_interstitial' => ['keymaster.admob.android.interstitial', 'string', false],
        'admob.android_rewarded' => ['keymaster.admob.android.rewarded', 'string', false],
        'admob.ios_app_id' => ['keymaster.admob.ios.app_id', 'string', false],
        'admob.ios_banner' => ['keymaster.admob.ios.banner', 'string', false],
        'admob.ios_interstitial' => ['keymaster.admob.ios.interstitial', 'string', false],
        'admob.ios_rewarded' => ['keymaster.admob.ios.rewarded', 'string', false],

        'certificates.price_cents' => ['keymaster.certificates.price_cents', 'int', false],
        'certificates.min_accuracy' => ['keymaster.certificates.min_accuracy', 'int', false],
    ];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Copies saved values into config. Called on every boot; reads one
     * cached array. Does nothing if the table does not exist yet.
     */
    public function applyToConfig(): void
    {
        foreach ($this->saved() as $key => $value) {
            $definition = self::DEFINITIONS[$key] ?? null;

            if ($definition !== null && $value !== null) {
                config([$definition[0] => $this->cast($value, $definition[1])]);
            }
        }
    }

    /**
     * Saves settings. Null or '' for a secret means "keep the current
     * value"; use forget() to remove one.
     *
     * @param  array<string, string|int|bool|null>  $values
     */
    public function save(array $values, User $by): void
    {
        $changed = [];

        DB::transaction(function () use ($values, $by, &$changed) {
            foreach ($values as $key => $value) {
                $definition = self::DEFINITIONS[$key] ?? null;

                if ($definition === null) {
                    continue;
                }

                [, $type, $secret] = $definition;

                if ($secret && ($value === null || $value === '')) {
                    continue;
                }

                $stored = match (true) {
                    $value === null || $value === '' => null,
                    $type === 'bool' => $value ? '1' : '0',
                    default => trim((string) $value),
                };

                $setting = Setting::query()->where('key', $key)->first() ?? (new Setting)->forceFill(['key' => $key]);
                $setting->forceFill([
                    'value' => $stored !== null && $secret ? Crypt::encryptString($stored) : $stored,
                    'is_secret' => $secret,
                    'updated_by' => $by->id,
                ])->save();

                $changed[] = $key;
            }
        });

        $this->flush();
        $this->applyToConfig();

        if ($changed !== []) {
            // Keys only: secret values never reach the audit log.
            $this->audit->record('settings.updated', $by, new: ['keys' => $changed], actor: $by);
        }
    }

    /**
     * @param  list<string>  $keys
     */
    public function forget(array $keys, User $by): void
    {
        Setting::query()->whereIn('key', $keys)->delete();
        $this->flush();
        $this->audit->record('settings.removed', $by, old: ['keys' => $keys], actor: $by);
    }

    /**
     * What the admin page shows for each setting: where the value comes
     * from ('saved' in the admin area, '.env', or not set) and, for
     * secrets, only a hint.
     *
     * @param  list<string>  $keys
     * @return array<string, array{source: 'saved'|'env'|'unset', value: string|int|bool|null, hint: string|null}>
     */
    public function describe(array $keys): array
    {
        $saved = $this->saved();
        $out = [];

        foreach ($keys as $key) {
            [$path, $type, $secret] = self::DEFINITIONS[$key];
            $current = config($path);
            $isSet = $type === 'bool' || ($current !== null && $current !== '');

            $out[$key] = [
                'source' => isset($saved[$key]) ? 'saved' : ($isSet ? 'env' : 'unset'),
                'value' => $secret || ! is_scalar($current) ? null : $this->cast((string) $current, $type),
                'hint' => $secret && $isSet && is_string($current) ? '••••'.mb_substr($current, -4) : null,
            ];
        }

        return $out;
    }

    /**
     * Saved values, decrypted. The cache holds the encrypted form, so
     * secrets are never stored in plain text in the cache either.
     *
     * @return array<string, string|null>
     */
    private function saved(): array
    {
        try {
            /** @var array<string, array{0: string|null, 1: bool}> $rows */
            $rows = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()
                ->get(['key', 'value', 'is_secret'])
                ->mapWithKeys(fn (Setting $s) => [$s->key => [$s->value, $s->is_secret]])
                ->all());
        } catch (QueryException|\PDOException) {
            return []; // database or table not ready (e.g. during install)
        }

        $values = [];

        foreach ($rows as $key => [$value, $isSecret]) {
            $values[$key] = $isSecret ? $this->decrypt($value) : $value;
        }

        return $values;
    }

    private function decrypt(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            report(new \RuntimeException('A saved secret setting could not be decrypted (APP_KEY changed?). Re-enter it in the admin area.'));

            return null;
        }
    }

    private function cast(string $value, string $type): string|int|bool
    {
        return match (true) {
            $type === 'bool' => in_array(strtolower($value), ['1', 'true', 'on', 'yes'], true),
            $type === 'int' => (int) $value,
            default => $value,
        };
    }

    private function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
