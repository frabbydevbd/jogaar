import { defineStore } from 'pinia'
import { apiRequest } from '../../../api/client'

/**
 * Owns list/detail/save state for /api/v1/admin/problem-challenges* —
 * mirrors modules/faqs/stores/faqs.js exactly.
 */
export const useProblemChallengesStore = defineStore('problemChallenges', {
  state: () => ({
    list: [],
    meta: null,
    current: null,
    loading: { list: false, detail: false, save: false, status: false },
    errors: { list: '', detail: '', save: {} },
  }),

  actions: {
    async fetchChallenges(filters) {
      this.loading.list = true
      this.errors.list = ''

      const result = await apiRequest({ url: '/admin/problem-challenges', params: filters })

      if (result.success) {
        this.list = result.data
        this.meta = result.meta
      } else {
        this.errors.list = result.message
      }

      this.loading.list = false

      return result
    },

    async fetchChallenge(id) {
      this.loading.detail = true
      this.errors.detail = ''

      const result = await apiRequest({ url: `/admin/problem-challenges/${id}` })

      if (result.success) {
        this.current = result.data
      } else {
        this.current = null
        this.errors.detail = result.message
      }

      this.loading.detail = false

      return result
    },

    async createChallenge(data) {
      this.loading.save = true
      this.errors.save = {}

      const result = await apiRequest({
        url: '/admin/problem-challenges',
        method: 'POST',
        data,
        successMessage: 'Challenge created.',
      })

      if (!result.success) this.errors.save = result.errors

      this.loading.save = false

      return result
    },

    async updateChallenge(id, data) {
      this.loading.save = true
      this.errors.save = {}

      const result = await apiRequest({
        url: `/admin/problem-challenges/${id}`,
        method: 'PUT',
        data,
        successMessage: 'Challenge updated.',
      })

      if (!result.success) this.errors.save = result.errors

      this.loading.save = false

      return result
    },

    async updateStatus(id, status) {
      this.loading.status = true

      const result = await apiRequest({
        url: `/admin/problem-challenges/${id}/status`,
        method: 'PUT',
        data: { status },
        confirm: true,
        confirmMessage: status === 'inactive' ? 'Deactivate this challenge?' : 'Activate this challenge?',
      })

      if (result.success) this.current = result.data

      this.loading.status = false

      return result
    },
  },
})
