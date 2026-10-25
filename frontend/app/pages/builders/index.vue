<script setup>
import { canonicalPath } from '~/utils/seo'
import Pagination from '~/components/ui/Pagination.vue'
import EmptyState from '~/components/ui/EmptyState.vue'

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
  description: t('seo.builders_description'),
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${canonicalPath(route, ['search', 'page'])}` }],
})
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <h1 class="sr-only">{{ t('builders.list_title') }}</h1>
    <p v-if="buildersStore.errors.list" class="text-red-600" role="alert">{{ buildersStore.errors.list }}</p>
    <EmptyState v-else-if="!buildersStore.loading.list && !buildersStore.list.length" :text="t('builders.none_found')" />

    <div v-else v-reveal-stagger class="grid gap-3">
      <NuxtLink
        v-for="builder in buildersStore.list"
        :key="builder.id"
        :to="$localePath(`/builders/${builder.id}`)"
        class="flex items-center justify-between rounded-lg border border-gray-200 p-4 hover:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary"
      >
        <span class="font-semibold text-gray-900">{{ builder.name }}</span>
        <span class="text-sm text-gray-500">{{ t('builders.commitment_count', { count: builder.commitment_count }) }}</span>
      </NuxtLink>
    </div>

    <Pagination v-if="buildersStore.meta" :meta="buildersStore.meta" @change="goToPage" />
  </div>
</template>
