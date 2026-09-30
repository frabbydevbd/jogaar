<script setup>
import Pagination from '~/components/ui/Pagination.vue'

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const config = useRuntimeConfig()
const buildersStore = useBuildersStore()

const filters = reactive({
  page: Number(route.query.page) || 1,
})

// SSR-fetched — same convention as pages/problems/index.vue, see
// docs/FRONTEND_ROUTES.md §6.
await buildersStore.fetchBuilders(filters)

function goToPage(page) {
  filters.page = page
  router.push({ query: { ...filters } })
  buildersStore.fetchBuilders(filters)
}

useSeoMeta({
  title: t('builders.list_title'),
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${route.fullPath}` }],
})
</script>

<template>
  <div class="max-w-4xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-semibold mb-6">{{ t('builders.list_title') }}</h1>

    <p v-if="buildersStore.errors.list" class="text-red-600" role="alert">{{ buildersStore.errors.list }}</p>
    <p v-else-if="!buildersStore.loading.list && !buildersStore.list.length">{{ t('builders.none_found') }}</p>

    <div v-else class="grid gap-3">
      <NuxtLink
        v-for="builder in buildersStore.list"
        :key="builder.id"
        :to="`/builders/${builder.id}`"
        class="flex items-center justify-between rounded-lg border border-gray-200 p-4 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <span class="font-semibold text-gray-900">{{ builder.name }}</span>
        <span class="text-sm text-gray-500">{{ t('builders.commitment_count', { count: builder.commitment_count }) }}</span>
      </NuxtLink>
    </div>

    <Pagination v-if="buildersStore.meta" :meta="buildersStore.meta" @change="goToPage" />
  </div>
</template>
