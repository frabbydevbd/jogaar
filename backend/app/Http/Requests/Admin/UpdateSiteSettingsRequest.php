<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Every key is optional (partial update) and nullable (clears it). The ID/
 * token formats are strict on purpose: the frontend interpolates these
 * values into inline <script> snippets, so the format check is also what
 * keeps anything script-like out of them. See
 * docs/SEO_AND_TRACKING_DESIGN.md §3.
 */
class UpdateSiteSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Pasted IDs commonly carry stray whitespace or lowercase letters, and
     * handles are entered with or without the leading "@" — normalize
     * before validating rather than rejecting.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['gtm_container_id', 'ga4_measurement_id'] as $key) {
            if (is_string($this->input($key))) {
                $normalized[$key] = strtoupper(preg_replace('/\s+/', '', $this->input($key)));
            }
        }

        if (is_string($this->input('google_client_id'))) {
            $normalized['google_client_id'] = trim($this->input('google_client_id'));
        }

        if (is_string($this->input('meta_pixel_id'))) {
            $normalized['meta_pixel_id'] = preg_replace('/\s+/', '', $this->input('meta_pixel_id'));
        }

        if (is_string($this->input('twitter_handle')) && trim($this->input('twitter_handle')) !== '') {
            $normalized['twitter_handle'] = '@'.ltrim(trim($this->input('twitter_handle')), '@');
        }

        if (is_array($this->input('social_profile_urls'))) {
            $normalized['social_profile_urls'] = array_values(array_filter(
                array_map(fn ($url) => is_string($url) ? trim($url) : $url, $this->input('social_profile_urls')),
                fn ($url) => $url !== '' && $url !== null,
            ));
        }

        $this->merge($normalized);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'site_name' => ['sometimes', 'nullable', 'string', 'max:60'],
            'site_name_bn' => ['sometimes', 'nullable', 'string', 'max:60'],
            'default_meta_description' => ['sometimes', 'nullable', 'string', 'max:300'],
            'default_meta_description_bn' => ['sometimes', 'nullable', 'string', 'max:300'],
            'default_og_image_url' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
            'twitter_handle' => ['sometimes', 'nullable', 'regex:/^@[A-Za-z0-9_]{1,15}$/'],
            'social_profile_urls' => ['sometimes', 'nullable', 'array', 'max:10'],
            'social_profile_urls.*' => ['url:http,https', 'max:255'],
            'google_site_verification' => ['sometimes', 'nullable', 'regex:/^[A-Za-z0-9_-]{10,100}$/'],
            'bing_site_verification' => ['sometimes', 'nullable', 'regex:/^[A-Za-z0-9]{10,64}$/'],
            'facebook_domain_verification' => ['sometimes', 'nullable', 'regex:/^[A-Za-z0-9]{10,64}$/'],
            'gtm_container_id' => ['sometimes', 'nullable', 'regex:/^GTM-[A-Z0-9]{4,12}$/'],
            'ga4_measurement_id' => ['sometimes', 'nullable', 'regex:/^G-[A-Z0-9]{4,16}$/'],
            'meta_pixel_id' => ['sometimes', 'nullable', 'regex:/^[0-9]{8,20}$/'],
            'google_client_id' => ['sometimes', 'nullable', 'regex:/^[0-9]+-[a-z0-9]+\.apps\.googleusercontent\.com$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'twitter_handle.regex' => 'Enter an X/Twitter handle like @jogaarbd.',
            'google_site_verification.regex' => 'Paste only the content="…" value from Google Search Console\'s meta tag.',
            'bing_site_verification.regex' => 'Paste only the content="…" value from Bing Webmaster Tools\' meta tag.',
            'facebook_domain_verification.regex' => 'Paste only the content="…" value from Meta\'s domain-verification meta tag.',
            'gtm_container_id.regex' => 'A GTM container ID looks like GTM-XXXXXXX.',
            'ga4_measurement_id.regex' => 'A GA4 measurement ID looks like G-XXXXXXXXXX.',
            'meta_pixel_id.regex' => 'A Meta Pixel ID is digits only.',
            'google_client_id.regex' => 'A Google OAuth client ID looks like 1234567890-abc123.apps.googleusercontent.com.',
        ];
    }
}
