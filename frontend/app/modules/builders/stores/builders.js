/**
 * Minimal, no-new-table builder directory — see
 * docs/BUILDER_DOMAIN_DESIGN.md §3/§7. Read-only: no "become a builder"
 * action lives here — commitment itself stays on the Problem detail page,
 * unchanged. Same list/detail state convention as problemsStore.
 */
export const useBuildersStore = defineStore('builders', {
  state: () => ({
    list: [],
    meta: null,
    current: null,

    loading: { list: false, detail: false },
    errors: { list: '', detail: '' },
  }),

  actions: {
    async fetchBuilders(filters = {}) {
      this.loading.list = true
      this.errors.list = ''

      const { request } = useApi()
      const result = await request({ url: '/builders', params: filters })

      if (result.success) {
        this.list = result.data
        this.meta = result.meta
      } else {
        this.errors.list = result.message
      }

      this.loading.list = false

      return result
    },

    async fetchBuilder(id) {
      this.loading.detail = true
      this.errors.detail = ''

      const { request } = useApi()
      const result = await request({ url: `/builders/${id}` })

      if (result.success) {
        this.current = result.data
      } else {
        this.current = null
        this.errors.detail = result.message
      }

      this.loading.detail = false

      return result
    },
  },
})
