import { defineStore } from 'pinia'
import { apiRequest } from '../../../api/client'

/**
 * Owns Solution moderation state and every /admin/solutions* call — list,
 * detail (which already embeds signal_summary/would_pay_prices/feedback,
 * see AdminSolutionResource + Admin\SolutionController::show()), and the
 * three separate workflow actions (publish/reject/archive — deliberately
 * not one generic status endpoint, unlike Problem, see
 * docs/SOLUTION_DOMAIN_DESIGN.md §16) plus feedback hide/unhide. Views
 * read this store and call its actions; see
 * docs/PROJECT_ARCHITECTURE.md §7.1/§7.2.
 *
 * List/filter *input* state (status filter, current page) stays local to
 * SolutionsList.vue, same as every other module store here.
 */
export const useSolutionsStore = defineStore('solutions', {
  state: () => ({
    list: [],
    meta: null,
    current: null,

    loading: {
      list: false,
      detail: false,
      publish: false,
      reject: false,
      archive: false,
      feedbackStatus: false,
    },
    errors: {
      list: '',
      detail: '',
      publish: '',
      reject: '',
      archive: '',
      feedbackStatus: '',
    },
  }),

  actions: {
    async fetchSolutions(filters) {
      this.loading.list = true
      this.errors.list = ''

      const result = await apiRequest({ url: '/admin/solutions', params: filters })

      if (result.success) {
        this.list = result.data
        this.meta = result.meta
      } else {
        this.errors.list = result.message
      }

      this.loading.list = false

      return result
    },

    async fetchSolution(id) {
      this.loading.detail = true
      this.errors.detail = ''

      const result = await apiRequest({ url: `/admin/solutions/${id}` })

      if (result.success) {
        this.current = result.data
      } else {
        this.current = null
        this.errors.detail = result.message
      }

      this.loading.detail = false

      return result
    },

    async publish(id) {
      this.loading.publish = true
      this.errors.publish = ''

      const result = await apiRequest({
        url: `/admin/solutions/${id}/publish`,
        method: 'POST',
        confirm: true,
        confirmMessage: 'Publish this solution? It will become publicly visible.',
      })

      if (result.success) {
        this.current = result.data
      } else if (!result.cancelled) {
        this.errors.publish = result.message
      }

      this.loading.publish = false

      return result
    },

    /**
     * No reason parameter — the backend's reject() takes none (see
     * docs/SOLUTION_DOMAIN_DESIGN.md §12: no rejection-reason column exists
     * on `solutions`, a deliberate divergence from Problem's own
     * `rejection_reason`). Do not invent a reason input the API would
     * silently discard.
     */
    async reject(id) {
      this.loading.reject = true
      this.errors.reject = ''

      const result = await apiRequest({
        url: `/admin/solutions/${id}/reject`,
        method: 'POST',
        confirm: true,
        confirmMessage: 'Reject this solution?',
      })

      if (result.success) {
        this.current = result.data
      } else if (!result.cancelled) {
        this.errors.reject = result.message
      }

      this.loading.reject = false

      return result
    },

    async archive(id) {
      this.loading.archive = true
      this.errors.archive = ''

      const result = await apiRequest({
        url: `/admin/solutions/${id}/archive`,
        method: 'POST',
        confirm: true,
        confirmMessage: 'Archive this published solution?',
      })

      if (result.success) {
        this.current = result.data
      } else if (!result.cancelled) {
        this.errors.archive = result.message
      }

      this.loading.archive = false

      return result
    },

    async updateFeedbackStatus(solutionId, feedbackId, status) {
      this.loading.feedbackStatus = true
      this.errors.feedbackStatus = ''

      const result = await apiRequest({
        url: `/admin/solutions/${solutionId}/feedback/${feedbackId}/status`,
        method: 'PUT',
        data: { status },
        confirm: status === 'hidden',
        confirmMessage: 'Hide this feedback from public view?',
      })

      if (result.success && this.current?.id === solutionId) {
        this.current.feedback = (this.current.feedback || []).map((item) =>
          item.id === feedbackId ? { ...item, status: result.data.status } : item,
        )
      } else if (!result.success && !result.cancelled) {
        this.errors.feedbackStatus = result.message
      }

      this.loading.feedbackStatus = false

      return result
    },
  },
})
