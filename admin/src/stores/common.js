import { defineStore } from 'pinia'
import { apiRequest } from '../api/client'

/**
 * Reference/lookup data shared by multiple modules — categories,
 * industries, locations (docs/API_DOCUMENTATION.md §5). Always the
 * *active* set via the public endpoints — the same "pick a category"
 * convenience lookup a public-frontend module would use. A module's own
 * CRUD screen (e.g. the categories admin list, which must also see
 * inactive rows) talks to the admin API through its own module store, not
 * through this store — see docs/PROJECT_ARCHITECTURE.md §7.3.
 *
 * This store owns exactly reference data — no module-specific CRUD state
 * belongs here; see docs/PROJECT_ARCHITECTURE.md §7.1/§7.3.
 *
 * Simple in-memory reuse, not a cache layer: each fetch* action is a
 * no-op if that data (or that exact locations filter) was already loaded,
 * unless { force: true } is passed.
 */
export const useCommonStore = defineStore('common', {
  state: () => ({
    categories: [],
    industries: [],
    locations: [],
    loadedLocationKeys: [],
    loaded: { categories: false, industries: false },
    loading: { categories: false, industries: false, locations: false },
    errors: { categories: null, industries: null, locations: null },
  }),

  actions: {
    async fetchCategories({ force = false } = {}) {
      if (this.loaded.categories && !force) return

      this.loading.categories = true
      this.errors.categories = null

      const result = await apiRequest({ url: '/categories', params: { per_page: 100 } })

      if (result.success) {
        this.categories = result.data
        this.loaded.categories = true
      } else {
        this.errors.categories = result.message
      }

      this.loading.categories = false
    },

    async fetchIndustries({ force = false } = {}) {
      if (this.loaded.industries && !force) return

      this.loading.industries = true
      this.errors.industries = null

      const result = await apiRequest({ url: '/industries', params: { per_page: 100 } })

      if (result.success) {
        this.industries = result.data
        this.loaded.industries = true
      } else {
        this.errors.industries = result.message
      }

      this.loading.industries = false
    },

    async fetchLocations({ type = null, parentId = null, force = false } = {}) {
      const key = `${type ?? 'all'}:${parentId ?? 'root'}`
      if (this.loadedLocationKeys.includes(key) && !force) return

      this.loading.locations = true
      this.errors.locations = null

      const result = await apiRequest({
        url: '/locations',
        params: { per_page: 100, type, parent_id: parentId },
      })

      if (result.success) {
        const existingIds = new Set(this.locations.map((l) => l.id))
        for (const location of result.data) {
          if (!existingIds.has(location.id)) this.locations.push(location)
        }
        this.loadedLocationKeys.push(key)
      } else {
        this.errors.locations = result.message
      }

      this.loading.locations = false
    },
  },
})
