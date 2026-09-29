import { defineStore } from 'pinia'
import { apiRequest } from '../../../api/client'

/**
 * The problem-reports moderation queue (ADMIN_MODULES.md's "Reports" nav
 * item) — GET/PUT /admin/problem-reports*. Separate from
 * modules/problems/stores/problems.js because this is a cross-problem
 * queue view, not scoped to one problem being reviewed.
 */
export const useReportsStore = defineStore('reports', {
  state: () => ({
    list: [],
    meta: null,
    current: null,
    loading: { list: false, detail: false, status: false },
    errors: { list: '', detail: '', status: '' },
  }),

  actions: {
    async fetchReports(filters) {
      this.loading.list = true
      this.errors.list = ''

      const result = await apiRequest({ url: '/admin/problem-reports', params: filters })

      if (result.success) {
        this.list = result.data
        this.meta = result.meta
      } else {
        this.errors.list = result.message
      }

      this.loading.list = false

      return result
    },

    async fetchReport(id) {
      this.loading.detail = true
      this.errors.detail = ''

      const result = await apiRequest({ url: `/admin/problem-reports/${id}` })

      if (result.success) {
        this.current = result.data
      } else {
        this.current = null
        this.errors.detail = result.message
      }

      this.loading.detail = false

      return result
    },

    async updateStatus(id, status) {
      this.loading.status = true
      this.errors.status = ''

      const result = await apiRequest({
        url: `/admin/problem-reports/${id}/status`,
        method: 'PUT',
        data: { status },
      })

      if (result.success) {
        this.current = result.data
        this.list = this.list.map((report) => (report.id === id ? result.data : report))
      } else {
        this.errors.status = result.message
      }

      this.loading.status = false

      return result
    },
  },
})
