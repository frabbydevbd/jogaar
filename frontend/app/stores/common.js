/**
 * Reference/lookup data shared by multiple modules — categories,
 * industries, locations (docs/API_DOCUMENTATION.md §5). A module reads
 * from this store instead of fetching its own copy of the same data; see
 * docs/PROJECT_ARCHITECTURE.md §7.3.
 *
 * This store owns exactly three things: universal API access is NOT one
 * of them (that's useApi(), used directly below, same as every other
 * store) — this file is reference data only. No module-specific CRUD
 * state belongs here; see docs/PROJECT_ARCHITECTURE.md §7.1/§7.3.
 *
 * Simple in-memory reuse, not a cache layer: each fetch* action is a
 * no-op if that data (or that exact locations filter) was already loaded,
 * unless { force: true } is passed.
 */
export const useCommonStore = defineStore('common', {
  state: () => ({
    categories: [],
    industries: [],
    locations: [],
    loadedLocationKeys: [],
    loaded: { categories: false, industries: false },
    loading: { categories: false, industries: false, locations: false, categoryDetail: false, industryDetail: false, locationDetail: false },
    errors: { categories: null, industries: null, locations: null, categoryDetail: null, industryDetail: null, locationDetail: null },

    // Single-item detail — one slot each, same convention as
    // problemsStore.current/solutionsStore.current (Phase 5.13).
    currentCategory: null,
    currentIndustry: null,
    currentLocation: null,
  }),

  actions: {
    async fetchCategories({ force = false } = {}) {
      if (this.loaded.categories && !force) return

      this.loading.categories = true
      this.errors.categories = null

      const { request } = useApi()
      const result = await request({ url: '/categories', params: { per_page: 100 } })

      if (result.success) {
        this.categories = result.data
        this.loaded.categories = true
      } else {
        this.errors.categories = result.message
      }

      this.loading.categories = false
    },

    async fetchIndustries({ force = false } = {}) {
      if (this.loaded.industries && !force) return

      this.loading.industries = true
      this.errors.industries = null

      const { request } = useApi()
      const result = await request({ url: '/industries', params: { per_page: 100 } })

      if (result.success) {
        this.industries = result.data
        this.loaded.industries = true
      } else {
        this.errors.industries = result.message
      }

      this.loading.industries = false
    },

    /**
     * Locations are filterable (type/parent_id) so a caller can load one
     * level of the division -> district -> upazila hierarchy at a time.
     * Results merge into the same flat `locations` array; a simple
     * "already asked this exact question" key list avoids re-fetching the
     * same filter combination.
     */
    async fetchLocations({ type = null, parentId = null, force = false } = {}) {
      const key = `${type ?? 'all'}:${parentId ?? 'root'}`
      if (this.loadedLocationKeys.includes(key) && !force) return

      this.loading.locations = true
      this.errors.locations = null

      const { request } = useApi()
      const result = await request({
        url: '/locations',
        params: { per_page: 100, type, parent_id: parentId },
      })

      if (result.success) {
        const existingIds = new Set(this.locations.map((l) => l.id))
        for (const location of result.data) {
          if (!existingIds.has(location.id)) this.locations.push(location)
        }
        this.loadedLocationKeys.push(key)
      } else {
        this.errors.locations = result.message
      }

      this.loading.locations = false
    },

    /**
     * Single-item detail fetches — same pattern as
     * problemsStore.fetchProblem()/solutionsStore.fetchSolution(): sets a
     * `current*` slot, never throws, and returns the raw result so the
     * calling page can `throw createError({ statusCode: 404 })` on failure.
     */
    async fetchCategoryBySlug(slug) {
      this.loading.categoryDetail = true
      this.errors.categoryDetail = null

      const { request } = useApi()
      const result = await request({ url: `/categories/${slug}` })

      this.currentCategory = result.success ? result.data : null
      if (!result.success) this.errors.categoryDetail = result.message

      this.loading.categoryDetail = false

      return result
    },

    async fetchIndustryBySlug(slug) {
      this.loading.industryDetail = true
      this.errors.industryDetail = null

      const { request } = useApi()
      const result = await request({ url: `/industries/${slug}` })

      this.currentIndustry = result.success ? result.data : null
      if (!result.success) this.errors.industryDetail = result.message

      this.loading.industryDetail = false

      return result
    },

    async fetchLocationBySlug(slug) {
      this.loading.locationDetail = true
      this.errors.locationDetail = null

      const { request } = useApi()
      const result = await request({ url: `/locations/${slug}` })

      this.currentLocation = result.success ? result.data : null
      if (!result.success) this.errors.locationDetail = result.message

      this.loading.locationDetail = false

      return result
    },
  },
})
