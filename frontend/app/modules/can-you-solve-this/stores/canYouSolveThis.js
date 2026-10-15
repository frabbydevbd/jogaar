/**
 * Owns the public "Can You Solve This?" snapshot — GET /can-you-solve-this.
 * A single curated item, not a list — same one-flat-fetch shape as
 * usePulseStore (see docs/CAN_YOU_SOLVE_THIS_DESIGN.md). `current` is
 * `null` both before the first fetch and when no challenge is currently
 * active — the component tells the two apart via `loading`/`fetched`.
 */
export const useCanYouSolveThisStore = defineStore('canYouSolveThis', {
  state: () => ({
    current: null,
    fetched: false,

    loading: { fetch: false },
    errors: { fetch: '' },
  }),

  actions: {
    async fetchCurrent() {
      this.loading.fetch = true
      this.errors.fetch = ''

      const { request } = useApi()
      const result = await request({ url: '/can-you-solve-this' })

      if (result.success) {
        this.current = result.data
      } else {
        this.current = null
        this.errors.fetch = result.message
      }

      this.fetched = true
      this.loading.fetch = false

      return result
    },
  },
})
