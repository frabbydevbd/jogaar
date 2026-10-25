/**
 * Owns every Solution API call and the state it produces — public
 * detail, and the caller's own solutions ("my/solutions"). Mirrors
 * modules/problems/stores/problems.js exactly (same split of loading/errors
 * per action, same never-throws request() contract). See
 * docs/PROJECT_ARCHITECTURE.md §7.2 and docs/SOLUTION_DOMAIN_DESIGN.md.
 *
 * The Problem detail page's "Solutions" section does NOT use this store —
 * that list/count is attached to the Problem resource itself
 * (problem.solutions/solution_count, from ProblemController::show()), so
 * problemsStore.current already has it with no extra request.
 */
export const useSolutionsStore = defineStore('solutions', {
  state: () => ({
    current: null,

    // Published solutions across the whole platform, newest-first — the
    // homepage's "Recent Solutions" section. A separate slot from
    // `myList`/`current`, same reasoning as problemsStore's own
    // list/featuredList split: one fetch must not clobber another.
    recentList: [],
    recentMeta: null,

    // The full, paginated /solutions browse page — same endpoint as
    // `recentList` above, but its own slot so paging through it never
    // clobbers the homepage's fixed "latest 6" section.
    list: [],
    meta: null,

    myList: [],
    myMeta: null,
    myCurrent: null,

    loading: {
      detail: false,
      recent: false,
      list: false,
      create: false,
      myList: false,
      myDetail: false,
      save: false,
      delete: false,
      submitForReview: false,
      signal: false,
      updateSignal: false,
      retractSignal: false,
      feedback: false,
      updateFeedback: false,
      deleteFeedback: false,
    },
    // detail/myList/myDetail hold a plain message (404/network); create/
    // save/signal/feedback/updateFeedback hold field-error objects (422);
    // delete/submitForReview/retractSignal/deleteFeedback hold a plain
    // message — same split convention as modules/problems/stores/problems.js.
    errors: {
      detail: '',
      recent: '',
      list: '',
      create: {},
      myList: '',
      myDetail: '',
      save: {},
      delete: '',
      submitForReview: '',
      signal: {},
      updateSignal: {},
      retractSignal: '',
      feedback: {},
      updateFeedback: {},
      deleteFeedback: '',
    },
  }),

  actions: {
    async fetchSolution(slug) {
      this.loading.detail = true
      this.errors.detail = ''

      const { request } = useApi()
      const result = await request({ url: `/solutions/${slug}` })

      if (result.success) {
        this.current = result.data
      } else {
        this.current = null
        this.errors.detail = result.message
      }

      this.loading.detail = false

      return result
    },

    /**
     * GET /api/v1/solutions — published-only, newest-first. See
     * SolutionService::listPublic()'s own doc-comment for why this
     * endpoint exists (a small, explicit reversal of
     * docs/SOLUTION_DOMAIN_DESIGN.md §15's original "no browse page"
     * scope) — now backs both the homepage's fixed "latest 6" section
     * (this action) and the full /solutions browse page (`fetchSolutions`
     * below), same endpoint, two independent state slots.
     */
    async fetchRecentSolutions(filters = {}) {
      this.loading.recent = true
      this.errors.recent = ''

      const { request } = useApi()
      const result = await request({ url: '/solutions', params: filters })

      if (result.success) {
        this.recentList = result.data
        this.recentMeta = result.meta
      } else {
        this.errors.recent = result.message
      }

      this.loading.recent = false

      return result
    },

    async fetchSolutions(filters = {}) {
      this.loading.list = true
      this.errors.list = ''

      const { request } = useApi()
      const result = await request({ url: '/solutions', params: filters })

      if (result.success) {
        this.list = result.data
        this.meta = result.meta
      } else {
        this.errors.list = result.message
      }

      this.loading.list = false

      return result
    },

    async createSolution(problemId, data) {
      this.loading.create = true
      this.errors.create = {}

      const { request } = useApi()
      const result = await request({ url: `/problems/${problemId}/solutions`, method: 'POST', data })

      if (result.success) useTracking().trackEvent('solution_created', { problem_id: problemId })
      else this.errors.create = result.errors

      this.loading.create = false

      return result
    },

    async fetchMySolutions(filters = {}) {
      this.loading.myList = true
      this.errors.myList = ''

      const { request } = useApi()
      const result = await request({ url: '/my/solutions', params: filters })

      if (result.success) {
        this.myList = result.data
        this.myMeta = result.meta
      } else {
        this.errors.myList = result.message
      }

      this.loading.myList = false

      return result
    },

    async fetchMySolution(id) {
      this.loading.myDetail = true
      this.errors.myDetail = ''

      const { request } = useApi()
      const result = await request({ url: `/my/solutions/${id}` })

      if (result.success) {
        this.myCurrent = result.data
      } else {
        this.myCurrent = null
        this.errors.myDetail = result.message
      }

      this.loading.myDetail = false

      return result
    },

    async updateMySolution(id, data) {
      this.loading.save = true
      this.errors.save = {}

      const { request } = useApi()
      const result = await request({ url: `/my/solutions/${id}`, method: 'PUT', data })

      if (result.success) {
        this.myCurrent = result.data
      } else {
        this.errors.save = result.errors
      }

      this.loading.save = false

      return result
    },

    async submitForReview(id) {
      this.loading.submitForReview = true
      this.errors.submitForReview = ''

      const { request } = useApi()
      const result = await request({ url: `/my/solutions/${id}/submit`, method: 'POST' })

      if (result.success) {
        this.myCurrent = result.data
        useTracking().trackEvent('solution_submitted')
      } else {
        this.errors.submitForReview = result.message
      }

      this.loading.submitForReview = false

      return result
    },

    async deleteMySolution(id, confirmMessage) {
      this.loading.delete = true
      this.errors.delete = ''

      const { request } = useApi()
      const result = await request({
        url: `/my/solutions/${id}`,
        method: 'DELETE',
        confirm: true,
        confirmMessage,
      })

      if (!result.success && !result.cancelled) this.errors.delete = result.message

      this.loading.delete = false

      return result
    },

    /**
     * Structured Solution signals — see
     * docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §5/§17. Same pattern as
     * problems.js's validate()/retractValidation(): `current.signal_summary`/
     * `my_signals` are updated locally on success rather than re-fetching
     * the whole solution.
     */
    async addSignal(solutionId, signalType, expectedPrice = null) {
      this.loading.signal = true
      this.errors.signal = {}

      const { request } = useApi()
      const data = { signal_type: signalType }
      if (expectedPrice !== null) data.expected_price = expectedPrice

      const result = await request({ url: `/solutions/${solutionId}/signals`, method: 'POST', data })

      if (result.success) useTracking().trackEvent('solution_signal', { solution_id: solutionId, signal_type: signalType, with_price: expectedPrice != null })

      if (result.success && this.current?.id === solutionId) {
        if (!this.current.my_signals.includes(signalType)) this.current.my_signals.push(signalType)
        this.current.signal_summary[signalType] = (this.current.signal_summary[signalType] || 0) + 1
      } else if (!result.success) {
        this.errors.signal = result.errors
      }

      this.loading.signal = false

      return result
    },

    /**
     * Only `would_pay` has updatable data (`expected_price`) — mirrors
     * ProblemValidationService::update()'s identical restriction on the
     * backend.
     */
    async updateSignal(solutionId, signalType, expectedPrice) {
      this.loading.updateSignal = true
      this.errors.updateSignal = {}

      const { request } = useApi()
      const result = await request({
        url: `/solutions/${solutionId}/signals/${signalType}`,
        method: 'PUT',
        data: { expected_price: expectedPrice },
      })

      if (result.success && this.current?.id === solutionId) {
        this.current.signal_summary = { ...this.current.signal_summary }
      } else if (!result.success) {
        this.errors.updateSignal = result.errors
      }

      this.loading.updateSignal = false

      return result
    },

    async retractSignal(solutionId, signalType) {
      this.loading.retractSignal = true
      this.errors.retractSignal = ''

      const { request } = useApi()
      const result = await request({ url: `/solutions/${solutionId}/signals/${signalType}`, method: 'DELETE' })

      if (result.success) useTracking().trackEvent('solution_signal_removed', { solution_id: solutionId, signal_type: signalType })

      if (result.success && this.current?.id === solutionId) {
        this.current.my_signals = this.current.my_signals.filter((type) => type !== signalType)
        this.current.signal_summary[signalType] = Math.max(0, (this.current.signal_summary[signalType] || 0) - 1)
      } else if (!result.success) {
        this.errors.retractSignal = result.message
      }

      this.loading.retractSignal = false

      return result
    },

    /**
     * Qualitative Solution feedback — one record per (solution, user), see
     * docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §6/§17. `current.feedback`
     * (the public/owner visible list) is intentionally left untouched here
     * — its shape differs by viewer (anonymous vs owner-named) and a fresh
     * submission doesn't need to appear in it immediately; the submitting
     * user's own content is tracked via `current.my_feedback` instead,
     * which the feedback form reads directly.
     */
    async submitFeedback(solutionId, text) {
      this.loading.feedback = true
      this.errors.feedback = {}

      const { request } = useApi()
      const result = await request({ url: `/solutions/${solutionId}/feedback`, method: 'POST', data: { feedback_text: text } })

      if (result.success) useTracking().trackEvent('solution_feedback_submitted', { solution_id: solutionId })

      if (result.success && this.current?.id === solutionId) {
        this.current.my_feedback = { feedback_text: result.data.feedback_text, status: result.data.status }
        this.current.feedback_count = (this.current.feedback_count || 0) + 1
      } else if (!result.success) {
        this.errors.feedback = result.errors
      }

      this.loading.feedback = false

      return result
    },

    async updateFeedback(solutionId, text) {
      this.loading.updateFeedback = true
      this.errors.updateFeedback = {}

      const { request } = useApi()
      const result = await request({ url: `/solutions/${solutionId}/feedback`, method: 'PUT', data: { feedback_text: text } })

      if (result.success && this.current?.id === solutionId) {
        this.current.my_feedback = { feedback_text: result.data.feedback_text, status: result.data.status }
      } else if (!result.success) {
        this.errors.updateFeedback = result.errors
      }

      this.loading.updateFeedback = false

      return result
    },

    async deleteFeedback(solutionId, confirmMessage) {
      this.loading.deleteFeedback = true
      this.errors.deleteFeedback = ''

      // Only decrement the visible-only feedback_count if the caller's own
      // feedback was actually counted in it (a hidden record never was).
      const wasVisible = this.current?.my_feedback?.status === 'visible'

      const { request } = useApi()
      const result = await request({
        url: `/solutions/${solutionId}/feedback`,
        method: 'DELETE',
        confirm: true,
        confirmMessage,
      })

      if (result.success && this.current?.id === solutionId) {
        this.current.my_feedback = null
        if (wasVisible) this.current.feedback_count = Math.max(0, (this.current.feedback_count || 0) - 1)
      } else if (!result.success && !result.cancelled) {
        this.errors.deleteFeedback = result.message
      }

      this.loading.deleteFeedback = false

      return result
    },
  },
})
