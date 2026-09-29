import { defineStore } from 'pinia'
import { apiRequest } from '../../../api/client'

/**
 * Owns list/detail/save state for /api/v1/admin/industries* — views read
 * from this store and call its actions instead of talking to the API
 * client directly. See docs/PROJECT_ARCHITECTURE.md §7.1/§7.2.
 *
 * List/filter *input* state stays local to IndustriesList.vue — per-view
 * UI state, not something another component needs to read.
 */
export const useIndustriesStore = defineStore('industries', {
  state: () => ({
    list: [],
    meta: null,
    current: null,
    loading: { list: false, detail: false, save: false, status: false },
    errors: { list: '', detail: '', save: {} },
  }),

  actions: {
    async fetchIndustries(filters) {
      this.loading.list = true
      this.errors.list = ''

      const result = await apiRequest({ url: '/admin/industries', params: filters })

      if (result.success) {
        this.list = result.data
        this.meta = result.meta
      } else {
        this.errors.list = result.message
      }

      this.loading.list = false

      return result
    },

    async fetchIndustry(id) {
      this.loading.detail = true
      this.errors.detail = ''

      const result = await apiRequest({ url: `/admin/industries/${id}` })

      if (result.success) {
        this.current = result.data
      } else {
        this.current = null
        this.errors.detail = result.message
      }

      this.loading.detail = false

      return result
    },

    async createIndustry(data) {
      this.loading.save = true
      this.errors.save = {}

      const result = await apiRequest({
        url: '/admin/industries',
        method: 'POST',
        data,
        successMessage: 'Industry created.',
      })

      if (!result.success) this.errors.save = result.errors

      this.loading.save = false

      return result
    },

    async updateIndustry(id, data) {
      this.loading.save = true
      this.errors.save = {}

      const result = await apiRequest({
        url: `/admin/industries/${id}`,
        method: 'PUT',
        data,
        successMessage: 'Industry updated.',
      })

      if (!result.success) this.errors.save = result.errors

      this.loading.save = false

      return result
    },

    async updateStatus(id, status) {
      this.loading.status = true

      const result = await apiRequest({
        url: `/admin/industries/${id}/status`,
        method: 'PUT',
        data: { status },
        confirm: true,
        confirmMessage: status === 'inactive' ? 'Deactivate this industry?' : 'Activate this industry?',
      })

      if (result.success) this.current = result.data

      this.loading.status = false

      return result
    },
  },
})
