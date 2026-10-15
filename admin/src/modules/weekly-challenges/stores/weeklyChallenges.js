import { defineStore } from 'pinia'
import { apiRequest } from '../../../api/client'

/**
 * Owns list/detail/save state for /api/v1/admin/weekly-challenges* —
 * mirrors modules/problem-challenges/stores/problemChallenges.js exactly.
 */
export const useWeeklyChallengesStore = defineStore('weeklyChallenges', {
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

      const result = await apiRequest({ url: '/admin/weekly-challenges', params: filters })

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

      const result = await apiRequest({ url: `/admin/weekly-challenges/${id}` })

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
        url: '/admin/weekly-challenges',
        method: 'POST',
        data,
        successMessage: 'Weekly challenge created.',
      })

      if (!result.success) this.errors.save = result.errors

      this.loading.save = false

      return result
    },

    async updateChallenge(id, data) {
      this.loading.save = true
      this.errors.save = {}

      const result = await apiRequest({
        url: `/admin/weekly-challenges/${id}`,
        method: 'PUT',
        data,
        successMessage: 'Weekly challenge updated.',
      })

      if (!result.success) this.errors.save = result.errors

      this.loading.save = false

      return result
    },

    async updateStatus(id, status) {
      this.loading.status = true

      const result = await apiRequest({
        url: `/admin/weekly-challenges/${id}/status`,
        method: 'PUT',
        data: { status },
        confirm: true,
        confirmMessage: `Change status to "${status}"?`,
      })

      if (result.success) this.current = result.data

      this.loading.status = false

      return result
    },
  },
})
