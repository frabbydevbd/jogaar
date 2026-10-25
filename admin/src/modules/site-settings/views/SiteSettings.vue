<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useSiteSettingsStore } from '../stores/siteSettings'

const siteSettingsStore = useSiteSettingsStore()
const saved = ref(false)

const textFields = [
  'site_name', 'site_name_bn', 'default_meta_description', 'default_meta_description_bn',
  'default_og_image_url', 'twitter_handle', 'google_site_verification', 'bing_site_verification',
  'facebook_domain_verification', 'gtm_container_id', 'ga4_measurement_id', 'meta_pixel_id',
  'google_client_id',
]

const form = reactive(Object.fromEntries(textFields.map((key) => [key, ''])))
// One URL per line in the textarea; sent as an array.
const socialProfileUrls = ref('')

// GA4 loaded directly AND a GA4 tag inside the GTM container would count
// every page view twice — worth a visible nudge, not a hard block (a GTM
// container may hold only non-GA tags).
const bothGoogleTagsSet = computed(() => form.gtm_container_id.trim() !== '' && form.ga4_measurement_id.trim() !== '')

const inputClass = 'font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500'

function fieldError(key) {
  const errors = siteSettingsStore.errors.save || {}
  if (errors[key]) return errors[key][0]
  // Array items come back as `social_profile_urls.0`, `.1`, …
  const nestedKey = Object.keys(errors).find((name) => name.startsWith(`${key}.`))
  return nestedKey ? errors[nestedKey][0] : ''
}

function fillForm(settings) {
  for (const key of textFields) form[key] = settings[key] || ''
  socialProfileUrls.value = (settings.social_profile_urls || []).join('\n')
}

async function load() {
  const result = await siteSettingsStore.fetchSettings()
  if (result.success) fillForm(result.data)
}

async function save() {
  saved.value = false

  const payload = Object.fromEntries(textFields.map((key) => [key, form[key].trim() || null]))
  payload.social_profile_urls = socialProfileUrls.value.split('\n').map((url) => url.trim()).filter(Boolean)

  const result = await siteSettingsStore.saveSettings(payload)
  if (result.success) {
    fillForm(result.data)
    saved.value = true
  }
}

onMounted(load)
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold mb-1">Site Settings</h1>
    <p class="text-sm text-gray-600 mb-6 max-w-2xl">
      SEO defaults and tracking IDs for the public site. Changes go live on the next page load — no deploy needed.
      Leave a field empty to turn that feature off.
    </p>

    <p v-if="siteSettingsStore.loading.fetch">Loading…</p>
    <p v-else-if="siteSettingsStore.errors.fetch" class="text-red-600" role="alert">{{ siteSettingsStore.errors.fetch }}</p>

    <form v-else class="flex flex-col gap-8 max-w-2xl" @submit.prevent="save">
      <fieldset class="flex flex-col gap-3">
        <legend class="text-base font-semibold mb-2">SEO defaults</legend>
        <p class="text-sm text-gray-600 -mt-1">Used on every page that doesn't set its own. Empty falls back to the built-in site name / homepage text.</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-site-name">
          Site name
          <input id="ss-site-name" v-model="form.site_name" type="text" maxlength="60" placeholder="Jogaar Bangladesh" :class="inputClass" />
        </label>
        <p v-if="fieldError('site_name')" class="text-red-600 text-sm" role="alert">{{ fieldError('site_name') }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-site-name-bn">
          সাইটের নাম (bn)
          <input id="ss-site-name-bn" v-model="form.site_name_bn" type="text" maxlength="60" placeholder="জোগাড় বাংলাদেশ" :class="inputClass" />
        </label>
        <p v-if="fieldError('site_name_bn')" class="text-red-600 text-sm" role="alert">{{ fieldError('site_name_bn') }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-description">
          Default meta description
          <textarea id="ss-description" v-model="form.default_meta_description" rows="2" maxlength="300" :class="inputClass"></textarea>
          <span class="font-normal text-xs text-gray-500">{{ form.default_meta_description.length }}/300 — Google shows roughly the first 155 characters.</span>
        </label>
        <p v-if="fieldError('default_meta_description')" class="text-red-600 text-sm" role="alert">{{ fieldError('default_meta_description') }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-description-bn">
          ডিফল্ট মেটা বিবরণ (bn)
          <textarea id="ss-description-bn" v-model="form.default_meta_description_bn" rows="2" maxlength="300" :class="inputClass"></textarea>
        </label>
        <p v-if="fieldError('default_meta_description_bn')" class="text-red-600 text-sm" role="alert">{{ fieldError('default_meta_description_bn') }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-og-image">
          Default share image URL
          <input id="ss-og-image" v-model="form.default_og_image_url" type="url" placeholder="https://…/share.png" :class="inputClass" />
          <span class="font-normal text-xs text-gray-500">1200×630 PNG/JPG. Problem, solution and challenge pages already use their own generated cards.</span>
        </label>
        <p v-if="fieldError('default_og_image_url')" class="text-red-600 text-sm" role="alert">{{ fieldError('default_og_image_url') }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-twitter">
          X / Twitter handle
          <input id="ss-twitter" v-model="form.twitter_handle" type="text" placeholder="@jogaarbd" :class="inputClass" />
        </label>
        <p v-if="fieldError('twitter_handle')" class="text-red-600 text-sm" role="alert">{{ fieldError('twitter_handle') }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-social">
          Official social profile URLs
          <textarea id="ss-social" v-model="socialProfileUrls" rows="3" placeholder="https://facebook.com/…&#10;https://linkedin.com/company/…" :class="inputClass"></textarea>
          <span class="font-normal text-xs text-gray-500">One per line, up to 10. Tells Google these profiles belong to this site.</span>
        </label>
        <p v-if="fieldError('social_profile_urls')" class="text-red-600 text-sm" role="alert">{{ fieldError('social_profile_urls') }}</p>
      </fieldset>

      <fieldset class="flex flex-col gap-3">
        <legend class="text-base font-semibold mb-2">Ownership verification</legend>
        <p class="text-sm text-gray-600 -mt-1">Paste only the <code>content="…"</code> value from each tool's HTML meta-tag method.</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-google-verify">
          Google Search Console
          <input id="ss-google-verify" v-model="form.google_site_verification" type="text" :class="inputClass" />
        </label>
        <p v-if="fieldError('google_site_verification')" class="text-red-600 text-sm" role="alert">{{ fieldError('google_site_verification') }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-bing-verify">
          Bing Webmaster Tools
          <input id="ss-bing-verify" v-model="form.bing_site_verification" type="text" :class="inputClass" />
        </label>
        <p v-if="fieldError('bing_site_verification')" class="text-red-600 text-sm" role="alert">{{ fieldError('bing_site_verification') }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-facebook-verify">
          Meta (Facebook) domain verification
          <input id="ss-facebook-verify" v-model="form.facebook_domain_verification" type="text" :class="inputClass" />
        </label>
        <p v-if="fieldError('facebook_domain_verification')" class="text-red-600 text-sm" role="alert">{{ fieldError('facebook_domain_verification') }}</p>
      </fieldset>

      <fieldset class="flex flex-col gap-3">
        <legend class="text-base font-semibold mb-2">Tracking</legend>
        <p class="text-sm text-gray-600 -mt-1">Each script loads only when its ID is set.</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-gtm">
          Google Tag Manager container ID
          <input id="ss-gtm" v-model="form.gtm_container_id" type="text" placeholder="GTM-XXXXXXX" :class="inputClass" />
        </label>
        <p v-if="fieldError('gtm_container_id')" class="text-red-600 text-sm" role="alert">{{ fieldError('gtm_container_id') }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-ga4">
          Google Analytics 4 measurement ID
          <input id="ss-ga4" v-model="form.ga4_measurement_id" type="text" placeholder="G-XXXXXXXXXX" :class="inputClass" />
        </label>
        <p v-if="fieldError('ga4_measurement_id')" class="text-red-600 text-sm" role="alert">{{ fieldError('ga4_measurement_id') }}</p>

        <p v-if="bothGoogleTagsSet" class="rounded-md bg-amber-50 border border-amber-200 px-3 py-2 text-sm text-amber-800" role="status">
          Both are set. If your GTM container also has a GA4 tag, every page view will be counted twice — use one or the other for GA4.
        </p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-pixel">
          Meta Pixel ID
          <input id="ss-pixel" v-model="form.meta_pixel_id" type="text" inputmode="numeric" placeholder="123456789012345" :class="inputClass" />
        </label>
        <p v-if="fieldError('meta_pixel_id')" class="text-red-600 text-sm" role="alert">{{ fieldError('meta_pixel_id') }}</p>
      </fieldset>

      <fieldset class="flex flex-col gap-3">
        <legend class="text-base font-semibold mb-2">Sign in with Google</legend>
        <p class="text-sm text-gray-600 -mt-1">
          Shows a "Sign in with Google" button on the login and register pages. Create an OAuth client ID (type: Web application) in
          Google Cloud Console → APIs &amp; Services → Credentials, and add every site origin (e.g. <code>https://your-domain.com</code>,
          <code>http://localhost:3000</code>) under <em>Authorized JavaScript origins</em>. No client secret is needed. Leave empty to hide the button.
        </p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="ss-google-client">
          Google OAuth client ID
          <input id="ss-google-client" v-model="form.google_client_id" type="text" placeholder="1234567890-abc….apps.googleusercontent.com" :class="inputClass" />
        </label>
        <p v-if="fieldError('google_client_id')" class="text-red-600 text-sm" role="alert">{{ fieldError('google_client_id') }}</p>
      </fieldset>

      <div class="flex items-center gap-3">
        <button
          type="submit"
          :disabled="siteSettingsStore.loading.save"
          class="rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
        >
          {{ siteSettingsStore.loading.save ? 'Saving…' : 'Save' }}
        </button>
        <p v-if="saved" class="text-sm text-emerald-700" role="status">Saved.</p>
      </div>
    </form>
  </div>
</template>
