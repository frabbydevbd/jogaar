<script setup>
import { canonicalPath } from '~/utils/seo'
import Pagination from '~/components/ui/Pagination.vue'
import ProblemRow from '~/modules/problems/components/ProblemRow.vue'
import EmptyState from '~/components/ui/EmptyState.vue'

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const config = useRuntimeConfig()
const problemsStore = useProblemsStore()
const commonStore = useCommonStore()

const filters = reactive({
  search: route.query.search || '',
  category_id: route.query.category_id || '',
  industry_id: route.query.industry_id || '',
  location_id: route.query.location_id || '',
  page: Number(route.query.page) || 1,
})

// SSR-fetched so the list is present in the initial HTML — see
// docs/FRONTEND_ROUTES.md §6 (public content pages render server-side).
await Promise.all([
  problemsStore.fetchProblems(filters),
  commonStore.fetchCategories(),
  commonStore.fetchIndustries(),
  commonStore.fetchLocations(),
])

function applyFilters() {
  filters.page = 1
  router.push({ query: { ...filters } })
  problemsStore.fetchProblems(filters)
}

function goToPage(page) {
  filters.page = page
  router.push({ query: { ...filters } })
  problemsStore.fetchProblems(filters)
}

// Real-time filtering: a select applies immediately (a discrete choice,
// no reason to wait); the search box debounces so a fast typer doesn't
// fire a request per keystroke. No new dependency — a plain
// setTimeout/clearTimeout, same "duplicate a few lines" convention this
// codebase already uses for small per-component logic (see formatDate()
// in SolutionFeedbackList.vue/CommentSection.vue).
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

// A flat selector grouped by administrative level — deliberately not a
// cascading multi-step picker, see docs/PROBLEM_DISCOVERY_DESIGN.md §15.
const divisions = computed(() => commonStore.locations.filter((l) => l.type === 'division'))
const districts = computed(() => commonStore.locations.filter((l) => l.type === 'district'))
const upazilas = computed(() => commonStore.locations.filter((l) => l.type === 'upazila'))

useSeoMeta({
  title: t('problems.list_title'),
  description: t('seo.problems_description'),
})

// Self-referencing canonical — see docs/PROBLEM_DISCOVERY_DESIGN.md §13:
// every filter/page combination canonicalizes to itself, never collapsed
// back to the bare listing.
useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${canonicalPath(route, ['search', 'category_id', 'industry_id', 'location_id', 'page'])}` }],
})
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <h1 class="sr-only">{{ t('problems.list_title') }}</h1>
    <div class="flex flex-wrap justify-center gap-2 mb-6">
      <label class="sr-only" for="problem-search">{{ t('problems.search_label') }}</label>
      <input
        id="problem-search"
        v-model="filters.search"
        type="text"
        :placeholder="t('problems.search_label')"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
        @input="onSearchInput"
        @keyup.enter="onSearchEnter"
      />

      <select
        v-model="filters.category_id"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
        @change="applyFilters"
      >
        <option value="">{{ t('problems.all_categories') }}</option>
        <option v-for="category in commonStore.categories" :key="category.id" :value="category.id">{{ $ln(category) }}</option>
      </select>

      <select
        v-model="filters.industry_id"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
        @change="applyFilters"
      >
        <option value="">{{ t('problems.all_industries') }}</option>
        <option v-for="industry in commonStore.industries" :key="industry.id" :value="industry.id">{{ $ln(industry) }}</option>
      </select>

      <select
        v-model="filters.location_id"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
        @change="applyFilters"
      >
        <option value="">{{ t('problems.all_locations') }}</option>
        <optgroup :label="t('problems.location_divisions')">
          <option v-for="location in divisions" :key="location.id" :value="location.id">{{ $ln(location) }}</option>
        </optgroup>
        <optgroup :label="t('problems.location_districts')">
          <option v-for="location in districts" :key="location.id" :value="location.id">{{ $ln(location) }}</option>
        </optgroup>
        <optgroup :label="t('problems.location_upazilas')">
          <option v-for="location in upazilas" :key="location.id" :value="location.id">{{ $ln(location) }}</option>
        </optgroup>
      </select>
    </div>

    <p v-if="problemsStore.errors.list" class="text-red-600" role="alert">{{ problemsStore.errors.list }}</p>
    <EmptyState v-else-if="!problemsStore.loading.list && !problemsStore.list.length" :text="t('problems.none_found')" />

    <div v-else v-reveal-stagger class="flex flex-col gap-3 lg:gap-1">
      <ProblemRow
        v-for="(problem, index) in problemsStore.list"
        :key="problem.id"
        :problem="problem"
        :rank="(problemsStore.meta ? (problemsStore.meta.current_page - 1) * problemsStore.meta.per_page : 0) + index + 1"
      />
    </div>

    <Pagination v-if="problemsStore.meta" :meta="problemsStore.meta" @change="goToPage" />
  </div>
</template>
