import { defineStore } from 'pinia'
import { apiRequest } from '../../../api/client'

/**
 * Every KPI is a live query at request time — no cached/persisted snapshot
 * on either side (see docs/PROBLEM_OPPORTUNITY_DESIGN.md §12 and the
 * Phase 5.15 final report). This store just holds the last fetched result.
 */
export const useDashboardStore = defineStore('dashboard', {
  state: () => ({
    summary: null,
    loading: false,
    error: '',
  }),

  actions: {
    async fetchDashboard() {
      this.loading = true
      this.error = ''

      const result = await apiRequest({ url: '/admin/dashboard' })

      if (result.success) {
        this.summary = result.data
      } else {
        this.error = result.message
      }

      this.loading = false

      return result
    },
  },
})
