/**
 * Admin-managed SEO defaults + tracking IDs from GET /site-settings — see
 * docs/SEO_AND_TRACKING_DESIGN.md. Fetched once per request by
 * plugins/site-settings.js; read by useSiteHead() and useTracking().
 *
 * The *Id getters re-check each ID's format even though the backend
 * already validates it on save: these values are interpolated into inline
 * <script> snippets, so a malformed one is treated as "not set" rather
 * than trusted.
 */
const ID_FORMATS = {
  gtm_container_id: /^GTM-[A-Z0-9]{4,12}$/,
  ga4_measurement_id: /^G-[A-Z0-9]{4,16}$/,
  meta_pixel_id: /^[0-9]{8,20}$/,
}

function validId(settings, key) {
  const value = settings[key]
  return typeof value === 'string' && ID_FORMATS[key].test(value) ? value : null
}

export const useSiteSettingsStore = defineStore('siteSettings', {
  state: () => ({
    settings: {},
    loaded: false,
  }),

  getters: {
    gtmId: (state) => validId(state.settings, 'gtm_container_id'),
    ga4Id: (state) => validId(state.settings, 'ga4_measurement_id'),
    pixelId: (state) => validId(state.settings, 'meta_pixel_id'),
    // True only once an SMS provider is configured on the server — until
    // then no phone sign-in UI is shown anywhere.
    phoneLoginEnabled: (state) => state.settings.phone_login_enabled === true,
  },

  actions: {
    /**
     * A failed fetch still marks the store loaded: the site then renders
     * with its built-in defaults and no tracking, rather than retrying on
     * every navigation or failing the page.
     */
    async fetchSettings() {
      if (this.loaded) return

      const { request } = useApi()
      const result = await request({ url: '/site-settings' })

      if (result.success) this.settings = result.data || {}
      this.loaded = true

      return result
    },
  },
})
