/**
 * Owns the public Weekly Challenge snapshot — GET /weekly-challenge. A
 * single curated item, not a list — same one-flat-fetch shape as
 * usePulseStore/useCanYouSolveThisStore (see
 * docs/WEEKLY_CHALLENGE_DESIGN.md). `current` is `null` both before the
 * first fetch and when no challenge is currently active — the component
 * tells the two apart via `loading`/`fetched`.
 */
export const useWeeklyChallengeStore = defineStore('weeklyChallenge', {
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
      const result = await request({ url: '/weekly-challenge' })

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
