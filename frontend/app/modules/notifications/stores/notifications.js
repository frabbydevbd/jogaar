/**
 * Owns the caller's own /my/notifications* API calls and the state they
 * produce — a new business module, its own store, per
 * docs/PROJECT_ARCHITECTURE.md §7.1 (same precedent as modules/solutions).
 * See docs/NOTIFICATIONS_DESIGN.md.
 */
export const useNotificationsStore = defineStore('notifications', {
  state: () => ({
    list: [],
    meta: null,
    unreadCount: 0,

    loading: { list: false, unreadCount: false, markRead: false, markAllRead: false },
    errors: { list: '', unreadCount: '', markRead: '', markAllRead: '' },
  }),

  actions: {
    async fetchNotifications(filters = {}) {
      this.loading.list = true
      this.errors.list = ''

      const { request } = useApi()
      const result = await request({ url: '/my/notifications', params: filters })

      if (result.success) {
        this.list = result.data
        this.meta = result.meta
      } else {
        this.errors.list = result.message
      }

      this.loading.list = false

      return result
    },

    async fetchUnreadCount() {
      this.loading.unreadCount = true
      this.errors.unreadCount = ''

      const { request } = useApi()
      const result = await request({ url: '/my/notifications/unread-count' })

      if (result.success) {
        this.unreadCount = result.data.unread_count
      } else {
        this.errors.unreadCount = result.message
      }

      this.loading.unreadCount = false

      return result
    },

    /**
     * Updates the matching row in `list` in place and decrements the
     * header badge locally, rather than re-fetching either — same
     * "patch what changed, don't re-fetch the whole thing" convention as
     * solutionsStore's signal/feedback actions.
     */
    async markAsRead(id) {
      this.loading.markRead = true
      this.errors.markRead = ''

      const { request } = useApi()
      const result = await request({ url: `/my/notifications/${id}/read`, method: 'POST' })

      if (result.success) {
        const notification = this.list.find((item) => item.id === id)
        if (notification && !notification.read_at) {
          notification.read_at = result.data.read_at
          this.unreadCount = Math.max(0, this.unreadCount - 1)
        }
      } else {
        this.errors.markRead = result.message
      }

      this.loading.markRead = false

      return result
    },

    async markAllAsRead() {
      this.loading.markAllRead = true
      this.errors.markAllRead = ''

      const { request } = useApi()
      const result = await request({ url: '/my/notifications/read-all', method: 'POST' })

      if (result.success) {
        const now = new Date().toISOString()
        this.list.forEach((item) => {
          if (!item.read_at) item.read_at = now
        })
        this.unreadCount = 0
      } else {
        this.errors.markAllRead = result.message
      }

      this.loading.markAllRead = false

      return result
    },
  },
})
