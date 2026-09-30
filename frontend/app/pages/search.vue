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

watch(
  () => route.query.q,
  (q) => {
    query.value = q || ''
    searchStore.search(query.value)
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
  <div class="max-w-4xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-semibold mb-6">{{ t('search.title') }}</h1>

    <form class="flex gap-2 mb-6" @submit.prevent="submit">
      <label class="sr-only" for="search-query">{{ t('nav.search_label') }}</label>
      <input
        id="search-query"
        v-model="query"
        type="search"
        :placeholder="t('nav.search_label')"
        class="flex-1 border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />
      <button
        type="submit"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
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
            <NuxtLink :to="linkFor(item)" class="block rounded-md border border-gray-200 px-3 py-2 hover:border-emerald-500">
              {{ item.name }}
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
