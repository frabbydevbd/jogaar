import { defineStore } from 'pinia'
import { apiRequest } from '../../../api/client'

/**
 * Owns list/detail/save state for /api/v1/admin/categories* — views read
 * from this store and call its actions instead of talking to the API
 * client directly. See docs/PROJECT_ARCHITECTURE.md §7.1/§7.2.
 *
 * List/filter *input* state stays local to CategoriesList.vue — per-view
 * UI state, not something another component needs to read.
 */
export const useCategoriesStore = defineStore('categories', {
  state: () => ({
    list: [],
    meta: null,
    current: null,
    roots: [],
    loading: { list: false, detail: false, save: false, status: false, roots: false },
    errors: { list: '', detail: '', save: {} },
  }),

  actions: {
    async fetchCategories(filters) {
      this.loading.list = true
      this.errors.list = ''

      const result = await apiRequest({ url: '/admin/categories', params: filters })

      if (result.success) {
        this.list = result.data
        this.meta = result.meta
      } else {
        this.errors.list = result.message
      }

      this.loading.list = false

      return result
    },

    async fetchCategory(id) {
      this.loading.detail = true
      this.errors.detail = ''

      const result = await apiRequest({ url: `/admin/categories/${id}` })

      if (result.success) {
        this.current = result.data
      } else {
        this.current = null
        this.errors.detail = result.message
      }

      this.loading.detail = false

      return result
    },

    /** Root categories only — the sole valid parent choice; see DATABASE_DESIGN.md. */
    async fetchRootCategories() {
      this.loading.roots = true

      const result = await apiRequest({ url: '/admin/categories', params: { per_page: 100 } })

      if (result.success) {
        this.roots = result.data.filter((category) => category.parent_id === null)
      }

      this.loading.roots = false

      return result
    },

    async createCategory(data) {
      this.loading.save = true
      this.errors.save = {}

      const result = await apiRequest({
        url: '/admin/categories',
        method: 'POST',
        data,
        successMessage: 'Category created.',
      })

      if (!result.success) this.errors.save = result.errors

      this.loading.save = false

      return result
    },

    async updateCategory(id, data) {
      this.loading.save = true
      this.errors.save = {}

      const result = await apiRequest({
        url: `/admin/categories/${id}`,
        method: 'PUT',
        data,
        successMessage: 'Category updated.',
      })

      if (!result.success) this.errors.save = result.errors

      this.loading.save = false

      return result
    },

    async updateStatus(id, status) {
      this.loading.status = true

      const result = await apiRequest({
        url: `/admin/categories/${id}/status`,
        method: 'PUT',
        data: { status },
        confirm: true,
        confirmMessage: status === 'inactive' ? 'Deactivate this category?' : 'Activate this category?',
      })

      if (result.success) this.current = result.data

      this.loading.status = false

      return result
    },
  },
})
