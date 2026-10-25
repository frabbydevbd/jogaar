<script>
// Module scope: survives this page being re-mounted within the session.
let lastTrackedQuery = null
</script>

<script setup>
import ProblemCard from '~/modules/problems/components/ProblemCard.vue'

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const config = useRuntimeConfig()
const searchStore = useSearchStore()

const query = ref(route.query.q || '')

// SSR-fetched so results are present in the initial HTML — same convention
// as pages/problems/index.vue, see docs/FRONTEND_ROUTES.md §6.
await searchStore.search(query.value)

function submit() {
  router.push({ query: { q: query.value } })
}

// GA4's recommended `search` event (Meta Pixel: standard `Search`). Sent
// from the browser — the first search is fetched during SSR, where no
// tracker exists. The search text itself is not sent (it's free text a
// user typed); only how many results it found.
function trackSearch() {
  // Re-mounting the page for the same search (e.g. switching language on
  // the results page) is not a new search — don't count it twice.
  if (!query.value || query.value === lastTrackedQuery) return
  lastTrackedQuery = query.value
  const results = searchStore.results || {}
  const count = ['problems', 'categories', 'industries', 'locations'].reduce((sum, key) => sum + (results[key]?.total || 0), 0)
  useTracking().trackEvent('search', { results_count: count })
}

onMounted(trackSearch)

watch(
  () => route.query.q,
  async (q) => {
    query.value = q || ''
    await searchStore.search(query.value)
    trackSearch()
  },
)

const groups = computed(() => {
  if (!searchStore.results) return []
  return [
    { key: 'problems', label: t('search.problems'), ...searchStore.results.problems },
    { key: 'categories', label: t('search.categories'), ...searchStore.results.categories },
    { key: 'industries', label: t('search.industries'), ...searchStore.results.industries },
    { key: 'locations', label: t('search.locations'), ...searchStore.results.locations },
  ]
})

const hasAnyResults = computed(() => groups.value.some((g) => g.total > 0))

// Category/Industry/Location detail pages now exist (Phase 5.13) — link
// directly to them instead of the /problems?...=id fallback used before.
function linkFor(item) {
  if (item.type === 'category') return `/categories/${item.slug}`
  if (item.type === 'industry') return `/industries/${item.slug}`
  return `/locations/${item.slug}`
}

useSeoMeta({
  title: t('search.title'),
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${route.fullPath}` }],
})
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <form class="flex gap-2 mb-6" @submit.prevent="submit">
      <label class="sr-only" for="search-query">{{ t('nav.search_label') }}</label>
      <input
        id="search-query"
        v-model="query"
        type="search"
        :placeholder="t('nav.search_label')"
        class="flex-1 border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
      />
      <button
        type="submit"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
      >
        {{ t('search.search_button') }}
      </button>
    </form>

    <p v-if="!query" class="text-gray-600">{{ t('search.empty_query') }}</p>
    <p v-else-if="searchStore.error" class="text-red-600" role="alert">{{ searchStore.error }}</p>
    <p v-else-if="searchStore.loading" class="text-gray-600">{{ t('search.loading') }}</p>
    <p v-else-if="!hasAnyResults" class="text-gray-600">
      {{ t('search.results_for', { query }) }} — {{ t('search.no_results') }}
    </p>

    <template v-else>
      <p class="text-sm text-gray-500 mb-6">{{ t('search.results_for', { query }) }}</p>

      <section v-for="group in groups" :key="group.key" v-show="group.total > 0" class="mb-8">
        <h2 class="text-lg font-semibold mb-3">{{ group.label }}</h2>

        <div v-if="group.key === 'problems'" class="grid gap-4">
          <ProblemCard v-for="problem in group.items" :key="problem.id" :problem="problem" />
        </div>

        <ul v-else class="grid gap-2">
          <li v-for="item in group.items" :key="item.id">
            <NuxtLink :to="$localePath(linkFor(item))" class="block rounded-md border border-gray-200 px-3 py-2 hover:border-secondary">
              {{ $ln(item) }}
            </NuxtLink>
          </li>
        </ul>

        <p v-if="group.total > group.items.length" class="mt-2 text-sm text-gray-500">
          {{ t('search.more_refine', { count: group.total - group.items.length }) }}
        </p>
      </section>
    </template>
  </div>
</template>
