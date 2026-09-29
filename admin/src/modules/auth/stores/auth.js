import { defineStore } from 'pinia'
import { apiRequest } from '../../../api/client'

/**
 * Single source of truth for "who is the current admin" — nothing else in
 * the app should keep its own copy of the user object. The guard is still
 * the Sanctum session cookie (see docs/PROJECT_ARCHITECTURE.md §5); this
 * store only caches what the API already told us about that session.
 *
 * Talks directly to the universal apiRequest() — auth has no business
 * logic beyond "call the endpoint, store the result," so a separate
 * authService.js would just be indirection (see
 * docs/PROJECT_ARCHITECTURE.md §7.2).
 */
export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    loaded: false,
    loading: false,
    errors: {},
  }),

  getters: {
    isAuthenticated: (state) => !!state.user,
    isAdmin: (state) => ['admin', 'super_admin'].includes(state.user?.role),
  },

  actions: {
    async fetchUser() {
      const result = await apiRequest({ url: '/auth/me' })

      this.user = result.success ? result.data : null
      this.loaded = true
    },

    async login(credentials) {
      this.loading = true
      this.errors = {}

      const result = await apiRequest({ url: '/auth/login', method: 'POST', data: credentials })

      this.loading = false

      if (result.success) {
        this.user = result.data
        this.loaded = true
      } else {
        this.errors = result.errors
      }

      return result
    },

    async logout() {
      await apiRequest({ url: '/auth/logout', method: 'POST' })
      this.user = null
    },
  },
})
