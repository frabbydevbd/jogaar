<?php

namespace Tests\Feature\Seo;

use App\Models\Setting;
use App\Models\User;
use App\Services\SiteSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/v1/site-settings + GET/PUT /api/v1/admin/site-settings — see
 * docs/SEO_AND_TRACKING_DESIGN.md.
 */
class SiteSettingTest extends TestCase
{
    use RefreshDatabase;

    // --- Public ---

    public function test_public_endpoint_returns_every_key_as_null_when_nothing_is_set(): void
    {
        $response = $this->getJson('/api/v1/site-settings')->assertOk();

        // Every stored key, plus the derived `phone_login_enabled` flag
        // (false until an SMS provider is configured — never stored).
        $this->assertSame([...array_keys(SiteSettingService::KEYS), 'phone_login_enabled'], array_keys($response->json('data')));
        $this->assertSame([], array_filter($response->json('data')));
        $this->assertFalse($response->json('data.phone_login_enabled'));
    }

    public function test_public_endpoint_reflects_an_admin_update_immediately(): void
    {
        $this->getJson('/api/v1/site-settings')->assertJsonPath('data.ga4_measurement_id', null); // primes the cache

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->putJson('/api/v1/admin/site-settings', ['ga4_measurement_id' => 'G-ABC1234567'])->assertOk();

        $this->getJson('/api/v1/site-settings')->assertJsonPath('data.ga4_measurement_id', 'G-ABC1234567');
    }

    // --- Admin auth ---

    public function test_guest_cannot_access_admin_site_settings(): void
    {
        $this->getJson('/api/v1/admin/site-settings')->assertStatus(401);
        $this->putJson('/api/v1/admin/site-settings', [])->assertStatus(401);
    }

    public function test_non_admin_cannot_access_admin_site_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/admin/site-settings')->assertStatus(403);
        $this->actingAs($user)->putJson('/api/v1/admin/site-settings', ['meta_pixel_id' => '123456789012345'])->assertStatus(403);
    }

    // --- Admin update ---

    public function test_admin_can_save_every_setting(): void
    {
        $admin = User::factory()->admin()->create();

        $payload = [
            'site_name' => 'Jogaar Bangladesh',
            'site_name_bn' => 'জোগাড় বাংলাদেশ',
            'default_meta_description' => 'Real problems, validated demand.',
            'default_meta_description_bn' => 'আসল সমস্যা, যাচাই করা চাহিদা।',
            'default_og_image_url' => 'https://example.com/og.png',
            'twitter_handle' => '@jogaarbd',
            'social_profile_urls' => ['https://facebook.com/jogaarbd', 'https://linkedin.com/company/jogaarbd'],
            'google_site_verification' => 'abcDEF123_-xyz',
            'bing_site_verification' => 'ABCDEF0123456789ABCDEF0123456789',
            'facebook_domain_verification' => 'abc123def456ghi789jkl',
            'gtm_container_id' => 'GTM-ABC1234',
            'ga4_measurement_id' => 'G-ABC1234567',
            'meta_pixel_id' => '123456789012345',
        ];

        $this->actingAs($admin)->putJson('/api/v1/admin/site-settings', $payload)
            ->assertOk()
            ->assertJson(['data' => $payload]);

        $this->assertSame($admin->id, Setting::query()->where('key', 'meta_pixel_id')->value('updated_by'));
        $this->assertSame('tracking', Setting::query()->where('key', 'meta_pixel_id')->value('group'));
        $this->assertSame('seo', Setting::query()->where('key', 'site_name')->value('group'));
    }

    public function test_update_is_partial_and_null_clears_a_key(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->putJson('/api/v1/admin/site-settings', [
            'ga4_measurement_id' => 'G-ABC1234567',
            'meta_pixel_id' => '123456789012345',
        ])->assertOk();

        $this->actingAs($admin)->putJson('/api/v1/admin/site-settings', ['meta_pixel_id' => null])
            ->assertOk()
            ->assertJsonPath('data.ga4_measurement_id', 'G-ABC1234567')
            ->assertJsonPath('data.meta_pixel_id', null);
    }

    public function test_ids_are_normalized_before_validation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->putJson('/api/v1/admin/site-settings', [
            'gtm_container_id' => ' gtm-abc1234 ',
            'ga4_measurement_id' => 'g-abc1234567',
            'meta_pixel_id' => '1234 5678 9012 345',
            'twitter_handle' => 'jogaarbd',
            'social_profile_urls' => ['https://facebook.com/jogaarbd', '', '  '],
        ])
            ->assertOk()
            ->assertJsonPath('data.gtm_container_id', 'GTM-ABC1234')
            ->assertJsonPath('data.ga4_measurement_id', 'G-ABC1234567')
            ->assertJsonPath('data.meta_pixel_id', '123456789012345')
            ->assertJsonPath('data.twitter_handle', '@jogaarbd')
            ->assertJsonPath('data.social_profile_urls', ['https://facebook.com/jogaarbd']);
    }

    /**
     * The frontend interpolates these into inline <script> snippets — the
     * format rules are what keep script-breaking input out.
     */
    public function test_malformed_or_script_like_ids_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->putJson('/api/v1/admin/site-settings', [
            'gtm_container_id' => "GTM-ABC');alert(1);//",
            'ga4_measurement_id' => 'UA-12345-1',
            'meta_pixel_id' => '12345abc',
            'google_site_verification' => '"><script>alert(1)</script>',
            'default_og_image_url' => 'javascript:alert(1)',
            'social_profile_urls' => ['not-a-url'],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'gtm_container_id', 'ga4_measurement_id', 'meta_pixel_id',
                'google_site_verification', 'default_og_image_url', 'social_profile_urls.0',
            ]);

        $this->assertSame(0, Setting::query()->count());
    }

    public function test_unknown_keys_are_ignored(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->putJson('/api/v1/admin/site-settings', ['some_other_key' => 'x'])->assertOk();

        $this->assertSame(0, Setting::query()->count());
    }
}
