import { defineStore } from 'pinia'
import { apiRequest } from '../../../api/client'
import { useCommonStore } from '../../../stores/common'

/**
 * Owns Problem moderation state and every /admin/problems* call — list,
 * detail (which already embeds evidence + reports, see AdminProblemResource),
 * structured-field edits, status transitions, evidence and comment
 * moderation. Views read this store and call its actions;
 * see docs/PROJECT_ARCHITECTURE.md §7.1/§7.2.
 *
 * List/filter *input* state (search box, status/category/industry/location
 * filters, current page) stays local to ProblemsList.vue, same as every
 * other module store here.
 */
export const useProblemsStore = defineStore('problems', {
  state: () => ({
    list: [],
    meta: null,
    current: null,

    comments: [],

    loading: {
      list: false,
      detail: false,
      save: false,
      status: false,
      featured: false,
      merge: false,
      suggestion: false,
      evidenceAdd: false,
      evidenceStatus: false,
      comments: false,
      commentStatus: false,
    },
    errors: {
      list: '',
      detail: '',
      save: {},
      status: {},
      featured: {},
      merge: {},
      suggestion: {},
      evidenceAdd: {},
      evidenceStatus: '',
      comments: '',
      commentStatus: '',
    },
  }),

  actions: {
    async fetchProblems(filters) {
      this.loading.list = true
      this.errors.list = ''

      const result = await apiRequest({ url: '/admin/problems', params: filters })

      if (result.success) {
        this.list = result.data
        this.meta = result.meta
      } else {
        this.errors.list = result.message
      }

      this.loading.list = false

      return result
    },

    async fetchProblem(id) {
      this.loading.detail = true
      this.errors.detail = ''

      const result = await apiRequest({ url: `/admin/problems/${id}` })

      if (result.success) {
        this.current = result.data
      } else {
        this.current = null
        this.errors.detail = result.message
      }

      this.loading.detail = false

      return result
    },

    async updateProblem(id, data) {
      this.loading.save = true
      this.errors.save = {}

      const result = await apiRequest({ url: `/admin/problems/${id}`, method: 'PUT', data })

      // Merge rather than replace — the PUT response doesn't carry the
      // detail-only computed fields (validation_summary, builders, ...).
      if (result.success) {
        this.current = { ...this.current, ...result.data }
      } else {
        this.errors.save = result.errors
      }

      this.loading.save = false

      return result
    },

    async updateStatus(id, status, reason) {
      this.loading.status = true
      this.errors.status = {}

      const confirmMessages = {
        published: 'Publish this problem? It will become publicly visible.',
        rejected: 'Reject this problem?',
        archived: 'Archive this published problem?',
      }

      const result = await apiRequest({
        url: `/admin/problems/${id}/status`,
        method: 'PUT',
        data: { status, reason },
        confirm: true,
        confirmMessage: confirmMessages[status] || 'Change this problem\'s status?',
      })

      if (result.success) {
        this.current = result.data
      } else if (!result.cancelled) {
        this.errors.status = result.errors
      }

      this.loading.status = false

      return result
    },

    async updateFeatured(id, isFeatured) {
      this.loading.featured = true
      this.errors.featured = {}

      const result = await apiRequest({
        url: `/admin/problems/${id}/featured`,
        method: 'PUT',
        data: { is_featured: isFeatured },
        confirm: true,
        confirmMessage: isFeatured ? 'Feature this problem?' : 'Unfeature this problem?',
      })

      if (result.success) {
        this.current = result.data
      } else if (!result.cancelled) {
        this.errors.featured = result.errors
      }

      this.loading.featured = false

      return result
    },

    async merge(id, duplicateOfId) {
      this.loading.merge = true
      this.errors.merge = {}

      const result = await apiRequest({
        url: `/admin/problems/${id}/merge`,
        method: 'POST',
        data: { duplicate_of_id: duplicateOfId },
        confirm: true,
        confirmMessage: `Merge this problem into problem #${duplicateOfId} as a duplicate? This archives it.`,
      })

      if (result.success) {
        this.current = result.data
      } else if (!result.cancelled) {
        this.errors.merge = result.errors
      }

      this.loading.merge = false

      return result
    },

    /**
     * A submitter's "Others" category/location — approve creates a real
     * Category/Location from the admin-edited `data` and assigns it;
     * dismiss discards the text. `kind` is 'category' | 'location'. The
     * shared option lists are force-refreshed so the new entry shows up in
     * every select right away.
     */
    async approveSuggestion(id, kind, data) {
      this.loading.suggestion = true
      this.errors.suggestion = {}

      const result = await apiRequest({
        url: `/admin/problems/${id}/suggestions/${kind}/approve`,
        method: 'POST',
        data,
        confirm: true,
        confirmMessage: `Create the ${kind} "${data.name}" and assign it to this problem? It becomes a public option immediately.`,
      })

      if (result.success) {
        this.current = { ...this.current, ...result.data }
        const commonStore = useCommonStore()
        if (kind === 'category') await commonStore.fetchCategories({ force: true })
        else await commonStore.fetchLocations({ force: true })
      } else if (!result.cancelled) {
        this.errors.suggestion = result.errors
      }

      this.loading.suggestion = false

      return result
    },

    async dismissSuggestion(id, kind) {
      this.loading.suggestion = true
      this.errors.suggestion = {}

      const result = await apiRequest({
        url: `/admin/problems/${id}/suggestions/${kind}`,
        method: 'DELETE',
        confirm: true,
        confirmMessage: `Dismiss the suggested ${kind}? The submitter's text will be discarded.`,
      })

      if (result.success) {
        this.current = { ...this.current, ...result.data }
      } else if (!result.cancelled) {
        this.errors.suggestion = result.errors
      }

      this.loading.suggestion = false

      return result
    },

    async addEvidence(problemId, data) {
      this.loading.evidenceAdd = true
      this.errors.evidenceAdd = {}

      const result = await apiRequest({
        url: `/admin/problems/${problemId}/evidence`,
        method: 'POST',
        data,
        formData: !!data.file,
      })

      if (result.success && this.current?.id === problemId) {
        this.current.evidence = [...(this.current.evidence || []), result.data]
      } else if (!result.success) {
        this.errors.evidenceAdd = result.errors
      }

      this.loading.evidenceAdd = false

      return result
    },

    async updateEvidenceStatus(problemId, evidenceId, status) {
      this.loading.evidenceStatus = true
      this.errors.evidenceStatus = ''

      const result = await apiRequest({
        url: `/admin/problems/${problemId}/evidence/${evidenceId}/status`,
        method: 'PUT',
        data: { status },
        confirm: status === 'hidden',
        confirmMessage: 'Hide this evidence from the public problem page?',
      })

      if (result.success && this.current?.id === problemId) {
        this.current.evidence = (this.current.evidence || []).map((item) =>
          item.id === evidenceId ? result.data : item,
        )
      } else if (!result.success && !result.cancelled) {
        this.errors.evidenceStatus = result.message
      }

      this.loading.evidenceStatus = false

      return result
    },

    /**
     * Comments live on their own admin endpoint, not embedded on
     * AdminProblemResource — see docs/COMMENT_DOMAIN_DESIGN.md §11 — so
     * this is a separate fetch, not a `this.current.comments` patch the
     * way evidence does it above.
     */
    async fetchComments(problemId) {
      this.loading.comments = true
      this.errors.comments = ''

      const result = await apiRequest({ url: `/admin/problems/${problemId}/comments` })

      if (result.success) {
        this.comments = result.data
      } else {
        this.errors.comments = result.message
      }

      this.loading.comments = false

      return result
    },

    async updateCommentStatus(problemId, commentId, status) {
      this.loading.commentStatus = true
      this.errors.commentStatus = ''

      const result = await apiRequest({
        url: `/admin/problems/${problemId}/comments/${commentId}/status`,
        method: 'PUT',
        data: { status },
        confirm: status === 'hidden',
        confirmMessage: 'Hide this comment from the public problem page?',
      })

      if (result.success) {
        await this.fetchComments(problemId)
      } else if (!result.cancelled) {
        this.errors.commentStatus = result.message
      }

      this.loading.commentStatus = false

      return result
    },
  },
})
