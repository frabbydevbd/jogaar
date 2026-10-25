<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * SEO defaults + analytics/pixel IDs, managed from the admin panel instead
 * of .env — see docs/SEO_AND_TRACKING_DESIGN.md.
 *
 * Every key here is served by the PUBLIC GET /site-settings endpoint: they
 * all end up in the page HTML anyway (a GA4/GTM/Pixel ID or a verification
 * token is not a secret). Never add a real secret (an API token, a
 * Conversions API access token) to this list without first splitting the
 * public endpoint's output from the admin one.
 */
class SiteSettingService
{
    public const CACHE_KEY = 'site_settings';

    /**
     * The full allowlist: key => group. Nothing outside it is ever read or
     * written; UpdateSiteSettingsRequest holds each key's validation rule.
     */
    public const KEYS = [
        'site_name' => 'seo',
        'site_name_bn' => 'seo',
        'default_meta_description' => 'seo',
        'default_meta_description_bn' => 'seo',
        'default_og_image_url' => 'seo',
        'twitter_handle' => 'seo',
        'social_profile_urls' => 'seo',
        'google_site_verification' => 'seo',
        'bing_site_verification' => 'seo',
        'facebook_domain_verification' => 'seo',
        'gtm_container_id' => 'tracking',
        'ga4_measurement_id' => 'tracking',
        'meta_pixel_id' => 'tracking',
        'google_client_id' => 'auth',
    ];

    /**
     * Every allowed key, null when never set. Cached until the next update —
     * the public frontend reads this on every SSR request.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        // Only the stored rows are cached; the full key list is built per
        // call, so a key added to KEYS later shows up (as null) without
        // needing a cache clear on deploy.
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()
            ->whereIn('key', array_keys(self::KEYS))
            ->pluck('value', 'key')
            ->all());

        $settings = [];
        foreach (array_keys(self::KEYS) as $key) {
            $settings[$key] = $stored[$key] ?? null;
        }

        return $settings;
    }

    /**
     * Partial update — only the keys present in $data change. A null (or
     * empty list) clears the key back to "not set".
     *
     * @param  array<string, mixed>  $data  Already validated.
     * @return array<string, mixed>
     */
    public function update(array $data, ?User $user): array
    {
        DB::transaction(function () use ($data, $user) {
            foreach (array_intersect_key($data, self::KEYS) as $key => $value) {
                if ($value === [] || $value === '') {
                    $value = null;
                }

                Setting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $value, 'group' => self::KEYS[$key], 'updated_by' => $user?->id],
                );
            }
        });

        Cache::forget(self::CACHE_KEY);

        return $this->all();
    }
}
