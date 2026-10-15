/**
 * Owns the public "Problem Pulse" snapshot — GET /problem-pulse. One flat
 * fetch of the whole `{ summary, sections, period }` payload; there's no
 * filtering/pagination input to own here, unlike every other module store,
 * since this is a single read-only snapshot endpoint (see
 * docs/PROBLEM_PULSE_DESIGN.md).
 */
export const usePulseStore = defineStore('pulse', {
  state: () => ({
    summary: null,
    sections: null,
    period: null,

    loading: {
      fetch: false,
    },
    errors: {
      fetch: '',
    },
  }),

  actions: {
    async fetchPulse() {
      this.loading.fetch = true
      this.errors.fetch = ''

      const { request } = useApi()
      const result = await request({ url: '/problem-pulse' })

      if (result.success) {
        this.summary = result.data.summary
        this.sections = result.data.sections
        this.period = result.data.period
      } else {
        this.errors.fetch = result.message
      }

      this.loading.fetch = false

      return result
    },
  },
})
