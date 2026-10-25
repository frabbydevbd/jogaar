import { defineStore } from 'pinia'
import { apiRequest } from '../../../api/client'

/**
 * SEO defaults + GA4/GTM/Meta Pixel IDs — /api/v1/admin/site-settings, a
 * single key-value document rather than a list, so there's no list/detail
 * split here. See docs/SEO_AND_TRACKING_DESIGN.md.
 */
export const useSiteSettingsStore = defineStore('siteSettings', {
  state: () => ({
    settings: null,
    loading: { fetch: false, save: false },
    errors: { fetch: '', save: {} },
  }),

  actions: {
    async fetchSettings() {
      this.loading.fetch = true
      this.errors.fetch = ''

      const result = await apiRequest({ url: '/admin/site-settings' })

      if (result.success) {
        this.settings = result.data
      } else {
        this.errors.fetch = result.message
      }

      this.loading.fetch = false

      return result
    },

    async saveSettings(data) {
      this.loading.save = true
      this.errors.save = {}

      const result = await apiRequest({
        url: '/admin/site-settings',
        method: 'PUT',
        data,
        successMessage: 'Site settings saved.',
      })

      if (result.success) {
        this.settings = result.data
      } else {
        this.errors.save = result.errors
      }

      this.loading.save = false

      return result
    },
  },
})
