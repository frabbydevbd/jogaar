<script setup>
import { canonicalPath } from '~/utils/seo'
import Pagination from '~/components/ui/Pagination.vue'
import SolutionCard from '~/modules/solutions/components/SolutionCard.vue'
import EmptyState from '~/components/ui/EmptyState.vue'

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const config = useRuntimeConfig()
const solutionsStore = useSolutionsStore()
const commonStore = useCommonStore()

// Mirrors pages/problems/index.vue's own filter/URL-state pattern exactly
// — see docs/SOLUTION_DOMAIN_DESIGN.md §22's updated status note
// (Solution Global Browse & Search phase). `direction` is the only sort
// axis exposed (asc/desc on published_at) — Solution has no second
// sortable column, see SolutionService::listPublic().
const filters = reactive({
  search: route.query.search || '',
  category_id: route.query.category_id || '',
  industry_id: route.query.industry_id || '',
  location_id: route.query.location_id || '',
  direction: route.query.direction === 'asc' ? 'asc' : 'desc',
  page: Number(route.query.page) || 1,
})

// SSR-fetched so the list is present in the initial HTML — see
// docs/FRONTEND_ROUTES.md §6 (public content pages render server-side).
await Promise.all([
  solutionsStore.fetchSolutions(filters),
  commonStore.fetchCategories(),
  commonStore.fetchIndustries(),
  commonStore.fetchLocations(),
])

function applyFilters() {
  filters.page = 1
  router.push({ query: { ...filters } })
  solutionsStore.fetchSolutions(filters)
}

function goToPage(nextPage) {
  filters.page = nextPage
  router.push({ query: { ...filters } })
  solutionsStore.fetchSolutions(filters)
}

// Real-time filtering, same convention as pages/problems/index.vue: a
// select/sort change applies immediately, the search box debounces.
let searchDebounce = null

function onSearchInput() {
  clearTimeout(searchDebounce)
  searchDebounce = setTimeout(applyFilters, 400)
}

function onSearchEnter() {
  clearTimeout(searchDebounce)
  applyFilters()
}

onBeforeUnmount(() => clearTimeout(searchDebounce))

// Same flat, non-cascading location selector as pages/problems/index.vue
// — see docs/PROBLEM_DISCOVERY_DESIGN.md §15.
const divisions = computed(() => commonStore.locations.filter((l) => l.type === 'division'))
const districts = computed(() => commonStore.locations.filter((l) => l.type === 'district'))
const upazilas = computed(() => commonStore.locations.filter((l) => l.type === 'upazila'))

useSeoMeta({
  title: t('solutions.list_title'),
  description: t('seo.solutions_description'),
})

// Self-referencing canonical — every filter/page combination canonicalizes
// to itself, same convention as pages/problems/index.vue.
useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${canonicalPath(route, ['search', 'category_id', 'industry_id', 'location_id', 'sort', 'direction', 'page'])}` }],
})
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 py-16">
    <h1 class="sr-only">{{ t('solutions.list_title') }}</h1>
    <div class="flex flex-wrap justify-center gap-2 mb-6">
      <label class="sr-only" for="solution-search">{{ t('solutions.search_label') }}</label>
      <input
        id="solution-search"
        v-model="filters.search"
        type="text"
        :placeholder="t('solutions.search_label')"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
        @input="onSearchInput"
        @keyup.enter="onSearchEnter"
      />

      <select
        v-model="filters.category_id"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
        @change="applyFilters"
      >
        <option value="">{{ t('solutions.all_categories') }}</option>
        <option v-for="category in commonStore.categories" :key="category.id" :value="category.id">{{ $ln(category) }}</option>
      </select>

      <select
        v-model="filters.industry_id"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
        @change="applyFilters"
      >
        <option value="">{{ t('solutions.all_industries') }}</option>
        <option v-for="industry in commonStore.industries" :key="industry.id" :value="industry.id">{{ $ln(industry) }}</option>
      </select>

      <select
        v-model="filters.location_id"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
        @change="applyFilters"
      >
        <option value="">{{ t('solutions.all_locations') }}</option>
        <optgroup :label="t('solutions.location_divisions')">
          <option v-for="location in divisions" :key="location.id" :value="location.id">{{ $ln(location) }}</option>
        </optgroup>
        <optgroup :label="t('solutions.location_districts')">
          <option v-for="location in districts" :key="location.id" :value="location.id">{{ $ln(location) }}</option>
        </optgroup>
        <optgroup :label="t('solutions.location_upazilas')">
          <option v-for="location in upazilas" :key="location.id" :value="location.id">{{ $ln(location) }}</option>
        </optgroup>
      </select>

      <label class="sr-only" for="solution-sort">{{ t('solutions.sort_label') }}</label>
      <select
        id="solution-sort"
        v-model="filters.direction"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
        @change="applyFilters"
      >
        <option value="desc">{{ t('solutions.sort_newest') }}</option>
        <option value="asc">{{ t('solutions.sort_oldest') }}</option>
      </select>
    </div>

    <p v-if="solutionsStore.errors.list" class="text-red-600" role="alert">{{ solutionsStore.errors.list }}</p>
    <EmptyState v-else-if="!solutionsStore.loading.list && !solutionsStore.list.length" :text="t('solutions.none_found')" />

    <div v-else v-reveal-stagger class="grid gap-5 md:grid-cols-3">
      <SolutionCard v-for="solution in solutionsStore.list" :key="solution.id" :solution="solution" />
    </div>

    <Pagination v-if="solutionsStore.meta" :meta="solutionsStore.meta" @change="goToPage" />
  </div>
</template>
