import { defineStore } from 'pinia'
import { apiRequest } from '../../../api/client'

/**
 * Owns list/detail/save state for /api/v1/admin/locations* — views read
 * from this store and call its actions instead of talking to the API
 * client directly. See docs/PROJECT_ARCHITECTURE.md §7.1/§7.2.
 *
 * List/filter *input* state stays local to LocationsList.vue — per-view
 * UI state, not something another component needs to read.
 */
export const useLocationsStore = defineStore('locations', {
  state: () => ({
    list: [],
    meta: null,
    current: null,
    parentOptions: [],
    loading: { list: false, detail: false, save: false, status: false, parentOptions: false },
    errors: { list: '', detail: '', save: {} },
  }),

  actions: {
    async fetchLocations(filters) {
      this.loading.list = true
      this.errors.list = ''

      const result = await apiRequest({ url: '/admin/locations', params: filters })

      if (result.success) {
        this.list = result.data
        this.meta = result.meta
      } else {
        this.errors.list = result.message
      }

      this.loading.list = false

      return result
    },

    async fetchLocation(id) {
      this.loading.detail = true
      this.errors.detail = ''

      const result = await apiRequest({ url: `/admin/locations/${id}` })

      if (result.success) {
        this.current = result.data
      } else {
        this.current = null
        this.errors.detail = result.message
      }

      this.loading.detail = false

      return result
    },

    /** All locations of one type — populates the parent dropdown (division for district, district for upazila). */
    async fetchParentOptions(type) {
      this.loading.parentOptions = true

      const result = await apiRequest({ url: '/admin/locations', params: { type, per_page: 200 } })

      this.parentOptions = result.success ? result.data : []
      this.loading.parentOptions = false

      return result
    },

    async createLocation(data) {
      this.loading.save = true
      this.errors.save = {}

      const result = await apiRequest({
        url: '/admin/locations',
        method: 'POST',
        data,
        successMessage: 'Location created.',
      })

      if (!result.success) this.errors.save = result.errors

      this.loading.save = false

      return result
    },

    async updateLocation(id, data) {
      this.loading.save = true
      this.errors.save = {}

      const result = await apiRequest({
        url: `/admin/locations/${id}`,
        method: 'PUT',
        data,
        successMessage: 'Location updated.',
      })

      if (!result.success) this.errors.save = result.errors

      this.loading.save = false

      return result
    },

    async updateStatus(id, status) {
      this.loading.status = true

      const result = await apiRequest({
        url: `/admin/locations/${id}/status`,
        method: 'PUT',
        data: { status },
        confirm: true,
        confirmMessage: status === 'inactive' ? 'Deactivate this location?' : 'Activate this location?',
      })

      if (result.success) this.current = result.data

      this.loading.status = false

      return result
    },
  },
})
