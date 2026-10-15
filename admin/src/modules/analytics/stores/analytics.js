import { defineStore } from 'pinia'
import { apiRequest } from '../../../api/client'

/**
 * Every number is a live query at request time over `analytics_events` —
 * no `analytics_daily_stats` table, no cache — same "dynamic aggregation"
 * posture as modules/dashboard/stores/dashboard.js. This store just holds
 * the last fetched result for the currently-selected date range.
 */
export const useAnalyticsStore = defineStore('analytics', {
  state: () => ({
    summary: null,
    days: 30,
    loading: false,
    error: '',
  }),

  actions: {
    async fetchAnalytics(days = this.days) {
      this.days = days
      this.loading = true
      this.error = ''

      const result = await apiRequest({ url: '/admin/analytics', params: { days } })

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
