<script setup>
import Pagination from '~/components/ui/Pagination.vue'
import ProblemCard from '~/modules/problems/components/ProblemCard.vue'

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

// A flat selector grouped by administrative level — deliberately not a
// cascading multi-step picker, see docs/PROBLEM_DISCOVERY_DESIGN.md §15.
const divisions = computed(() => commonStore.locations.filter((l) => l.type === 'division'))
const districts = computed(() => commonStore.locations.filter((l) => l.type === 'district'))
const upazilas = computed(() => commonStore.locations.filter((l) => l.type === 'upazila'))

useSeoMeta({
  title: t('problems.list_title'),
})

// Self-referencing canonical — see docs/PROBLEM_DISCOVERY_DESIGN.md §13:
// every filter/page combination canonicalizes to itself, never collapsed
// back to the bare listing.
useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${route.fullPath}` }],
})
</script>

<template>
  <div class="max-w-4xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-semibold mb-6">{{ t('problems.list_title') }}</h1>

    <form class="flex flex-wrap gap-2 mb-6" @submit.prevent="applyFilters">
      <label class="sr-only" for="problem-search">{{ t('problems.search_label') }}</label>
      <input
        id="problem-search"
        v-model="filters.search"
        type="text"
        :placeholder="t('problems.search_label')"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />

      <select
        v-model="filters.category_id"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">{{ t('problems.all_categories') }}</option>
        <option v-for="category in commonStore.categories" :key="category.id" :value="category.id">{{ category.name }}</option>
      </select>

      <select
        v-model="filters.industry_id"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">{{ t('problems.all_industries') }}</option>
        <option v-for="industry in commonStore.industries" :key="industry.id" :value="industry.id">{{ industry.name }}</option>
      </select>

      <select
        v-model="filters.location_id"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">{{ t('problems.all_locations') }}</option>
        <optgroup :label="t('problems.location_divisions')">
          <option v-for="location in divisions" :key="location.id" :value="location.id">{{ location.name }}</option>
        </optgroup>
        <optgroup :label="t('problems.location_districts')">
          <option v-for="location in districts" :key="location.id" :value="location.id">{{ location.name }}</option>
        </optgroup>
        <optgroup :label="t('problems.location_upazilas')">
          <option v-for="location in upazilas" :key="location.id" :value="location.id">{{ location.name }}</option>
        </optgroup>
      </select>

      <button
        type="submit"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ t('problems.filter_button') }}
      </button>

      <NuxtLink
        to="/problems/submit"
        class="ml-auto rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ t('problems.submit_button') }}
      </NuxtLink>
    </form>

    <p v-if="problemsStore.errors.list" class="text-red-600" role="alert">{{ problemsStore.errors.list }}</p>
    <p v-else-if="!problemsStore.loading.list && !problemsStore.list.length">{{ t('problems.none_found') }}</p>

    <div v-else class="grid gap-4">
      <ProblemCard v-for="problem in problemsStore.list" :key="problem.id" :problem="problem" />
    </div>

    <Pagination v-if="problemsStore.meta" :meta="problemsStore.meta" @change="goToPage" />
  </div>
</template>
