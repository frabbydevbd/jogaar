import { defineStore } from 'pinia'
import { apiRequest } from '../../../api/client'

/**
 * Owns list/detail state and the status/role mutations for
 * /api/v1/admin/users* — views read from this store and call its
 * actions instead of talking to the API client directly. See
 * docs/PROJECT_ARCHITECTURE.md §7.1/§7.2.
 *
 * List/filter *input* state (search box, role/status filters, current
 * page) stays local to UsersList.vue — it's per-view UI state, not
 * something another component needs to read; see
 * docs/PROJECT_ARCHITECTURE.md §7.2.
 */
export const useUsersStore = defineStore('users', {
  state: () => ({
    list: [],
    meta: null,
    current: null,
    loading: { list: false, detail: false, status: false, role: false },
    // list/detail hold a plain message (401/403/404/network); status/role
    // hold field-error objects (422) — see UserDetail.vue for how a
    // non-field failure (e.g. the 403 escalation case) is shown from the
    // action's own return value instead.
    errors: { list: '', detail: '', status: {}, role: {} },
  }),

  actions: {
    async fetchUsers(filters) {
      this.loading.list = true
      this.errors.list = ''

      const result = await apiRequest({ url: '/admin/users', params: filters })

      if (result.success) {
        this.list = result.data
        this.meta = result.meta
      } else {
        this.errors.list = result.message
      }

      this.loading.list = false

      return result
    },

    async fetchUser(id) {
      this.loading.detail = true
      this.errors.detail = ''

      const result = await apiRequest({ url: `/admin/users/${id}` })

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
      this.errors.status = {}

      const result = await apiRequest({
        url: `/admin/users/${id}/status`,
        method: 'PUT',
        data: { status },
        confirm: true,
        confirmMessage: status === 'inactive' ? 'Deactivate this user?' : 'Activate this user?',
      })

      if (result.success) {
        this.current = result.data
      } else if (!result.cancelled) {
        this.errors.status = result.errors
      }

      this.loading.status = false

      return result
    },

    async updateRole(id, role) {
      this.loading.role = true
      this.errors.role = {}

      const result = await apiRequest({ url: `/admin/users/${id}/role`, method: 'PUT', data: { role } })

      if (result.success) {
        this.current = result.data
      } else {
        this.errors.role = result.errors
      }

      this.loading.role = false

      return result
    },
  },
})
