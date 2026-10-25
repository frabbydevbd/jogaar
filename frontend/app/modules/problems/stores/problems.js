/**
 * Owns every Problems API call and the state it produces — public listing/
 * detail, submission, and the caller's own problems ("my/problems"). See
 * docs/PROJECT_ARCHITECTURE.md §7.2 and docs/PROBLEM_DOMAIN_DESIGN.md §16.
 *
 * List/detail *filter inputs* (search box, category/industry/location
 * pickers, current page) stay local to the page that owns them — this
 * store owns the fetch itself, not the filter values, same as every other
 * module store in this app.
 */
export const useProblemsStore = defineStore('problems', {
  state: () => ({
    list: [],
    meta: null,
    current: null,

    featuredList: [],

    comments: [],

    myList: [],
    myMeta: null,
    myCurrent: null,

    loading: {
      list: false,
      featured: false,
      detail: false,
      myList: false,
      myDetail: false,
      submit: false,
      save: false,
      delete: false,
      submitForReview: false,
      evidence: false,
      report: false,
      validate: false,
      updateValidation: false,
      retractValidation: false,
      commitToBuild: false,
      retractBuildCommitment: false,
      comments: false,
      postComment: false,
      updateComment: false,
      deleteComment: false,
    },
    // list/detail/myList/myDetail hold a plain message (404/network);
    // submit/save/evidence/report hold field-error objects (422) — same
    // split as every other module store, see modules/users/stores/users.js
    // on the admin side.
    errors: {
      list: '',
      featured: '',
      detail: '',
      myList: '',
      myDetail: '',
      submit: {},
      save: {},
      delete: '',
      submitForReview: '',
      evidence: {},
      report: {},
      validate: {},
      updateValidation: {},
      retractValidation: '',
      commitToBuild: {},
      retractBuildCommitment: '',
      comments: '',
      postComment: {},
      updateComment: {},
      deleteComment: '',
    },
  }),

  actions: {
    async fetchProblems(filters = {}) {
      this.loading.list = true
      this.errors.list = ''

      const { request } = useApi()
      const result = await request({ url: '/problems', params: filters })

      if (result.success) {
        this.list = result.data
        this.meta = result.meta
      } else {
        this.errors.list = result.message
      }

      this.loading.list = false

      return result
    },

    /**
     * A separate slot from `list` — the homepage renders both a "latest"
     * and a "featured" section side by side, so one must not clobber the
     * other. Same `GET /problems` endpoint, just `?is_featured=1`; no new
     * endpoint. See docs/PROBLEM_DOMAIN_DESIGN.md.
     */
    async fetchFeaturedProblems(filters = {}) {
      this.loading.featured = true
      this.errors.featured = ''

      const { request } = useApi()
      const result = await request({ url: '/problems', params: { ...filters, is_featured: 1 } })

      if (result.success) {
        this.featuredList = result.data
      } else {
        this.errors.featured = result.message
      }

      this.loading.featured = false

      return result
    },

    async fetchProblem(slug) {
      this.loading.detail = true
      this.errors.detail = ''

      const { request } = useApi()
      const result = await request({ url: `/problems/${slug}` })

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
     * One-step submission — `{title, raw_submission, category_id?,
     * location_id?}` lands straight in `pending_review`, no separate
     * "submit for review" call. See docs/PROBLEM_DOMAIN_DESIGN.md §7.
     */
    async submitProblem(data) {
      this.loading.submit = true
      this.errors.submit = {}

      const { request } = useApi()
      const result = await request({ url: '/problems', method: 'POST', data })

      if (result.success) useTracking().trackEvent('problem_submitted')
      else this.errors.submit = result.errors

      this.loading.submit = false

      return result
    },

    async reportProblem(id, data) {
      this.loading.report = true
      this.errors.report = {}

      const { request } = useApi()
      const result = await request({ url: `/problems/${id}/report`, method: 'POST', data })

      if (result.success) useTracking().trackEvent('problem_reported', { problem_id: id, reason: data.reason })
      else this.errors.report = result.errors

      this.loading.report = false

      return result
    },

    /**
     * Comments — see docs/COMMENT_DOMAIN_DESIGN.md §11. Public read, no
     * auth required. After any mutation, the simplest-correct approach is
     * to refetch the (small, unpaginated) list rather than patch the
     * nested parent/replies shape client-side.
     */
    async fetchComments(problemId) {
      this.loading.comments = true
      this.errors.comments = ''

      const { request } = useApi()
      const result = await request({ url: `/problems/${problemId}/comments` })

      if (result.success) {
        this.comments = result.data
      } else {
        this.errors.comments = result.message
      }

      this.loading.comments = false

      return result
    },

    async postComment(problemId, { body, parentId = null }) {
      this.loading.postComment = true
      this.errors.postComment = {}

      const { request } = useApi()
      const result = await request({
        url: `/problems/${problemId}/comments`,
        method: 'POST',
        data: { body, parent_id: parentId },
      })

      if (result.success) {
        useTracking().trackEvent('comment_posted', { problem_id: problemId, is_reply: !!parentId })
        await this.fetchComments(problemId)
      } else {
        this.errors.postComment = result.errors
      }

      this.loading.postComment = false

      return result
    },

    async updateComment(problemId, commentId, body) {
      this.loading.updateComment = true
      this.errors.updateComment = {}

      const { request } = useApi()
      const result = await request({
        url: `/problems/${problemId}/comments/${commentId}`,
        method: 'PUT',
        data: { body },
      })

      if (result.success) {
        await this.fetchComments(problemId)
      } else {
        this.errors.updateComment = result.errors
      }

      this.loading.updateComment = false

      return result
    },

    async deleteComment(problemId, commentId) {
      this.loading.deleteComment = true
      this.errors.deleteComment = ''

      const { request } = useApi()
      const result = await request({
        url: `/problems/${problemId}/comments/${commentId}`,
        method: 'DELETE',
        confirm: true,
        confirmMessage: 'Delete this comment? Any replies to it will be deleted too.',
      })

      if (result.success) {
        await this.fetchComments(problemId)
      } else if (!result.cancelled) {
        this.errors.deleteComment = result.message
      }

      this.loading.deleteComment = false

      return result
    },

    async fetchMyProblems(filters = {}) {
      this.loading.myList = true
      this.errors.myList = ''

      const { request } = useApi()
      const result = await request({ url: '/my/problems', params: filters })

      if (result.success) {
        this.myList = result.data
        this.myMeta = result.meta
      } else {
        this.errors.myList = result.message
      }

      this.loading.myList = false

      return result
    },

    async fetchMyProblem(id) {
      this.loading.myDetail = true
      this.errors.myDetail = ''

      const { request } = useApi()
      const result = await request({ url: `/my/problems/${id}` })

      if (result.success) {
        this.myCurrent = result.data
      } else {
        this.myCurrent = null
        this.errors.myDetail = result.message
      }

      this.loading.myDetail = false

      return result
    },

    async updateMyProblem(id, data) {
      this.loading.save = true
      this.errors.save = {}

      const { request } = useApi()
      const result = await request({ url: `/my/problems/${id}`, method: 'PUT', data })

      if (result.success) {
        this.myCurrent = result.data
      } else {
        this.errors.save = result.errors
      }

      this.loading.save = false

      return result
    },

    async deleteMyProblem(id, confirmMessage) {
      this.loading.delete = true
      this.errors.delete = ''

      const { request } = useApi()
      const result = await request({
        url: `/my/problems/${id}`,
        method: 'DELETE',
        confirm: true,
        confirmMessage,
      })

      if (!result.success && !result.cancelled) this.errors.delete = result.message

      this.loading.delete = false

      return result
    },

    async submitForReview(id) {
      this.loading.submitForReview = true
      this.errors.submitForReview = ''

      const { request } = useApi()
      const result = await request({ url: `/my/problems/${id}/submit`, method: 'POST' })

      if (result.success) {
        useTracking().trackEvent('problem_submitted', { source: 'draft' })
        this.myCurrent = result.data
      } else {
        this.errors.submitForReview = result.message
      }

      this.loading.submitForReview = false

      return result
    },

    async addEvidence(id, data) {
      this.loading.evidence = true
      this.errors.evidence = {}

      const { request } = useApi()
      const result = await request({
        url: `/my/problems/${id}/evidence`,
        method: 'POST',
        data,
        formData: !!data.file,
      })

      // `id` arrives as route.params.id — a string — while myCurrent.id is
      // the numeric id from the API; a strict === here silently never
      // matched, so a successful add (201) never appeared in the list
      // until a full reload (a real report: "Add evidence click korle
      // last created evidence list a show hoy na").
      if (result.success) useTracking().trackEvent('evidence_added', { problem_id: Number(id), evidence_type: data.type, with_file: !!data.file })

      if (result.success && String(this.myCurrent?.id) === String(id)) {
        this.myCurrent.evidence = [...(this.myCurrent.evidence || []), result.data]
      } else if (!result.success) {
        this.errors.evidence = result.errors
      }

      this.loading.evidence = false

      return result
    },

    /**
     * Community demand signals — see docs/PROBLEM_VALIDATION_DESIGN.md.
     * `current.my_signals`/`current.validation_summary` (populated by
     * `fetchProblem()`, since the backend attaches both only to the
     * single-item detail response) are updated locally on success rather
     * than re-fetching the whole problem — keeps each button's
     * click-to-feedback loop to one request, matching the "keep the UI
     * simple" instruction.
     */
    async validate(problemId, signalType, expectedBudget = null) {
      this.loading.validate = true
      this.errors.validate = {}

      const { request } = useApi()
      const result = await request({
        url: `/problems/${problemId}/validations`,
        method: 'POST',
        data: { signal_type: signalType, expected_budget: expectedBudget },
      })

      // The demand signals are this product's core conversion — "I have
      // this problem too" / "I need a solution" / "I'd pay for it".
      if (result.success) useTracking().trackEvent('problem_validated', { problem_id: problemId, signal_type: signalType, with_budget: expectedBudget != null })

      if (result.success && this.current?.id === problemId) {
        if (!this.current.my_signals.includes(signalType)) this.current.my_signals.push(signalType)
        this.current.validation_summary[signalType] = (this.current.validation_summary[signalType] || 0) + 1
      } else if (!result.success) {
        this.errors.validate = result.errors
      }

      this.loading.validate = false

      return result
    },

    async updateValidationBudget(problemId, expectedBudget) {
      this.loading.updateValidation = true
      this.errors.updateValidation = {}

      const { request } = useApi()
      const result = await request({
        url: `/problems/${problemId}/validations/willing_to_pay`,
        method: 'PUT',
        data: { expected_budget: expectedBudget },
      })

      if (!result.success) this.errors.updateValidation = result.errors

      this.loading.updateValidation = false

      return result
    },

    async retractValidation(problemId, signalType) {
      this.loading.retractValidation = true
      this.errors.retractValidation = ''

      const { request } = useApi()
      const result = await request({ url: `/problems/${problemId}/validations/${signalType}`, method: 'DELETE' })

      if (result.success) useTracking().trackEvent('problem_validation_removed', { problem_id: problemId, signal_type: signalType })

      if (result.success && this.current?.id === problemId) {
        this.current.my_signals = this.current.my_signals.filter((type) => type !== signalType)
        this.current.validation_summary[signalType] = Math.max(0, (this.current.validation_summary[signalType] || 0) - 1)
      } else if (!result.success) {
        this.errors.retractValidation = result.message
      }

      this.loading.retractValidation = false

      return result
    },

    /**
     * Supply-side "I'm building this" commitment — see
     * docs/BUILDER_DOMAIN_DESIGN.md. Same pattern as validate()/
     * retractValidation(): `current.builder_count`/`builders`/`am_building`
     * are updated locally on success rather than re-fetching the whole
     * problem. No `note` input is exposed in this UI cut — the API accepts
     * one, but nothing in the approved public UX asks for a note field.
     */
    async commitToBuild(problemId) {
      this.loading.commitToBuild = true
      this.errors.commitToBuild = {}

      const { request } = useApi()
      const result = await request({ url: `/problems/${problemId}/builders`, method: 'POST' })

      if (result.success) useTracking().trackEvent('build_commitment', { problem_id: problemId })

      if (result.success && this.current?.id === problemId) {
        const me = useAuthStore().user
        this.current.am_building = true
        this.current.builder_count = (this.current.builder_count || 0) + 1
        if (me && !this.current.builders.some((b) => b.id === me.id)) {
          this.current.builders.push({ id: me.id, name: me.name })
        }
      } else if (!result.success) {
        this.errors.commitToBuild = result.errors
      }

      this.loading.commitToBuild = false

      return result
    },

    async retractBuildCommitment(problemId) {
      this.loading.retractBuildCommitment = true
      this.errors.retractBuildCommitment = ''

      const { request } = useApi()
      const result = await request({ url: `/problems/${problemId}/builders`, method: 'DELETE' })

      if (result.success) useTracking().trackEvent('build_commitment_removed', { problem_id: problemId })

      if (result.success && this.current?.id === problemId) {
        const me = useAuthStore().user
        this.current.am_building = false
        this.current.builder_count = Math.max(0, (this.current.builder_count || 0) - 1)
        if (me) this.current.builders = this.current.builders.filter((b) => b.id !== me.id)
      } else if (!result.success) {
        this.errors.retractBuildCommitment = result.message
      }

      this.loading.retractBuildCommitment = false

      return result
    },
  },
})
