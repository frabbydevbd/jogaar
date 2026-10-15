/**
 * Owns the two profile mutations (update profile, change password) and
 * their loading/error/message state, so ProfileCard.vue/ChangePasswordCard.vue
 * stay UI-only — see docs/PROJECT_ARCHITECTURE.md §7.1/§7.2.
 *
 * The authenticated user record itself is NOT duplicated here — after a
 * successful profile update this store writes the result straight into
 * useAuthStore().user, which stays the single source of truth (see
 * modules/auth/stores/auth.js).
 */
export const useProfileStore = defineStore('profile', {
  state: () => ({
    loading: { profile: false, password: false },
    errors: { profile: {}, password: {} },
    messages: { profile: '', password: '' },
  }),

  actions: {
    /**
     * `successMessage` is supplied by the caller, already translated
     * (`t('profile.saved')`) — the store has no business doing i18n
     * itself, that's a component-layer concern. See
     * docs/PROJECT_ARCHITECTURE.md §7.2.
     */
    async updateProfile(data, successMessage) {
      this.loading.profile = true
      this.errors.profile = {}
      this.messages.profile = ''

      // A real HTTP PUT with a multipart body is never parsed into
      // $_FILES by PHP (only POST is) — Laravel's own convention for a
      // file upload on an update is POST plus a `_method` override field,
      // same as the avatar upload's own backend test uses.
      const hasFile = !!data.avatar
      const { request } = useApi()
      const result = await request({
        url: '/user/profile',
        method: hasFile ? 'POST' : 'PUT',
        data: hasFile ? { ...data, _method: 'PUT' } : data,
        formData: hasFile,
        successMessage,
      })

      if (result.success) {
        useAuthStore().user = result.data
        this.messages.profile = result.message
      } else {
        this.errors.profile = result.errors
      }

      this.loading.profile = false

      return result
    },

    async changePassword(data, successMessage) {
      this.loading.password = true
      this.errors.password = {}
      this.messages.password = ''

      const { request } = useApi()
      const result = await request({ url: '/user/password', method: 'PUT', data, successMessage })

      if (result.success) {
        this.messages.password = result.message
      } else {
        this.errors.password = result.errors
      }

      this.loading.password = false

      return result
    },
  },
})
