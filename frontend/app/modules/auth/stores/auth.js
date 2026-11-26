/**
 * Single source of truth for "who is the current user" — nothing else in
 * the app should keep its own copy of the user object. The guard is still
 * the Sanctum session cookie (see docs/PROJECT_ARCHITECTURE.md §5); this
 * store only caches what the API already told us about that session.
 *
 * Talks directly to the universal useApi().request() — auth has no
 * business logic beyond "call the endpoint, store the result," so a
 * separate authService.js would just be indirection (see
 * docs/PROJECT_ARCHITECTURE.md §7.2).
 */
export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    loaded: false,
    loading: false,
    errors: {},
    phoneLoading: false,
    phoneErrors: {},
  }),

  getters: {
    isAuthenticated: (state) => !!state.user,
    isAdmin: (state) => ['admin', 'super_admin'].includes(state.user?.role),
  },

  actions: {
    async fetchUser() {
      const { request } = useApi()
      const result = await request({ url: '/auth/me' })

      this.user = result.success ? result.data : null
      this.loaded = true
    },

    async login(credentials) {
      this.loading = true
      this.errors = {}

      const { request } = useApi()
      const result = await request({ url: '/auth/login', method: 'POST', data: credentials })

      this.loading = false

      if (result.success) {
        this.user = result.data
        this.loaded = true
        useTracking().trackEvent('login', { method: 'email' })
      } else {
        this.errors = result.errors
      }

      return result
    },

    /**
     * AuthenticationService::register() starts a session for the new user
     * server-side (Auth::login() + session regenerate) — registering logs
     * the user in immediately, same as login(), so this mirrors login()
     * exactly rather than requiring a separate follow-up call.
     */
    async register(data) {
      this.loading = true
      this.errors = {}

      const { request } = useApi()
      const result = await request({ url: '/auth/register', method: 'POST', data })

      this.loading = false

      if (result.success) {
        this.user = result.data
        this.loaded = true
        useTracking().trackEvent('sign_up', { method: 'email' })
      } else {
        this.errors = result.errors
      }

      return result
    },

    /**
     * "Sign in with Google" — `credential` is the ID token the Google button
     * hands back. The backend verifies it and logs in (or creates) the
     * account through the same session flow as login(); `meta.created`
     * tells a brand-new account apart for analytics.
     */
    async loginWithGoogle(credential) {
      this.loading = true
      this.errors = {}

      const { request } = useApi()
      const result = await request({ url: '/auth/google', method: 'POST', data: { credential } })

      this.loading = false

      if (result.success) {
        this.user = result.data
        this.loaded = true
        useTracking().trackEvent(result.meta?.created ? 'sign_up' : 'login', { method: 'google' })
      } else {
        this.errors = result.errors
      }

      return result
    },

    /**
     * Phone + OTP — see docs/API_DOCUMENTATION.md §2. `purpose: 'link'`
     * adds a verified phone to the logged-in account instead of signing in.
     * Errors land in `phoneErrors`, separate from the e-mail form's.
     */
    async requestPhoneCode(phone, { link = false } = {}) {
      this.phoneLoading = true
      this.phoneErrors = {}

      const { request } = useApi()
      const result = await request({ url: link ? '/user/phone/code' : '/auth/phone/code', method: 'POST', data: { phone } })

      this.phoneLoading = false
      if (!result.success) this.phoneErrors = Object.keys(result.errors || {}).length ? result.errors : { phone: [result.message] }

      return result
    },

    async verifyPhoneCode({ phone, code, name = null }, { link = false } = {}) {
      this.phoneLoading = true
      this.phoneErrors = {}

      const { request } = useApi()
      const result = await request({
        url: link ? '/user/phone/verify' : '/auth/phone/verify',
        method: 'POST',
        data: link ? { phone, code } : { phone, code, name },
      })

      this.phoneLoading = false

      if (result.success) {
        this.user = result.data
        this.loaded = true
        if (!link) useTracking().trackEvent(result.meta?.created ? 'sign_up' : 'login', { method: 'phone' })
      } else {
        this.phoneErrors = Object.keys(result.errors || {}).length ? result.errors : { code: [result.message] }
      }

      return result
    },

    async logout() {
      const { request } = useApi()
      await request({ url: '/auth/logout', method: 'POST' })
      this.user = null
    },

    /**
     * Same generic response whether or not the email has an account (see
     * docs/API_DOCUMENTATION.md §2) — this store, like the backend, never
     * branches UI state on that distinction.
     */
    async forgotPassword(email) {
      this.loading = true
      this.errors = {}

      const { request } = useApi()
      const result = await request({ url: '/auth/forgot-password', method: 'POST', data: { email } })

      this.loading = false

      if (!result.success) this.errors = result.errors

      return result
    },

    /**
     * Laravel's reset doesn't start a session — never sets this.user here,
     * unlike login()/register().
     */
    async resetPassword(data) {
      this.loading = true
      this.errors = {}

      const { request } = useApi()
      const result = await request({ url: '/auth/reset-password', method: 'POST', data })

      this.loading = false

      if (!result.success) this.errors = result.errors

      return result
    },
  },
})
