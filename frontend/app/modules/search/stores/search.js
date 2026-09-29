/**
 * Global search — see docs/API_DOCUMENTATION.md §7. Results are grouped by
 * type (problems/categories/industries/locations), each already capped and
 * counted server-side; this store just holds the raw grouped response.
 */
export const useSearchStore = defineStore('search', {
  state: () => ({
    results: null,
    loading: false,
    error: null,
  }),

  actions: {
    async search(query) {
      this.loading = true
      this.error = null

      const { request } = useApi()
      const result = await request({ url: '/search', params: { q: query } })

      if (result.success) {
        this.results = result.data
      } else {
        this.error = result.message
      }

      this.loading = false
    },
  },
})
