/**
 * Public CMS pages + FAQs — see docs/DATABASE_DESIGN.md §10. Read-only, no
 * admin actions here (those live in the admin panel, a separate app).
 */
export const useCmsStore = defineStore('cms', {
  state: () => ({
    currentPage: null,
    faqs: [],

    loading: { page: false, faqs: false },
    errors: { page: '', faqs: '' },
  }),

  actions: {
    async fetchPage(slug) {
      this.loading.page = true
      this.errors.page = ''

      const { request } = useApi()
      const result = await request({ url: `/pages/${slug}` })

      if (result.success) {
        this.currentPage = result.data
      } else {
        this.currentPage = null
        this.errors.page = result.message
      }

      this.loading.page = false

      return result
    },

    async fetchFaqs() {
      this.loading.faqs = true
      this.errors.faqs = ''

      const { request } = useApi()
      const result = await request({ url: '/faqs' })

      if (result.success) {
        this.faqs = result.data
      } else {
        this.errors.faqs = result.message
      }

      this.loading.faqs = false

      return result
    },
  },
})
