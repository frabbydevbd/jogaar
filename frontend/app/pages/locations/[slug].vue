<script setup>
import Pagination from '~/components/ui/Pagination.vue'
import ProblemCard from '~/modules/problems/components/ProblemCard.vue'

const { t, locale } = useI18n()
const route = useRoute()
const router = useRouter()
const config = useRuntimeConfig()
const commonStore = useCommonStore()
const problemsStore = useProblemsStore()

const result = await commonStore.fetchLocationBySlug(route.params.slug)

if (!result.success) {
  throw createError({ statusCode: 404, statusMessage: t('locations.not_found') })
}

const page = ref(Number(route.query.page) || 1)

// location_id is hierarchy-inclusive server-side (ProblemService::
// resolveLocationIds() — a division's problem list already includes its
// districts'/upazilas' problems) — not re-derived client-side here.
await problemsStore.fetchProblems({ location_id: commonStore.currentLocation.id, page: page.value })

function goToPage(newPage) {
  page.value = newPage
  router.push({ query: { page: newPage } })
  problemsStore.fetchProblems({ location_id: commonStore.currentLocation.id, page: newPage })
}

function displayName(item) {
  return locale.value === 'bn' ? item.name_bn || item.name : item.name
}

useSeoMeta({
  title: () => displayName(commonStore.currentLocation),
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}/locations/${route.params.slug}` }],
})
</script>

<template>
  <div class="max-w-4xl mx-auto px-4 py-8">
    <template v-if="commonStore.currentLocation">
      <p v-if="commonStore.currentLocation.parent" class="mb-2 text-sm">
        <NuxtLink :to="`/locations/${commonStore.currentLocation.parent.slug}`" class="text-emerald-700 hover:underline">
          &larr; {{ displayName(commonStore.currentLocation.parent) }}
        </NuxtLink>
      </p>

      <h1 class="text-2xl font-semibold">{{ displayName(commonStore.currentLocation) }}</h1>

      <h2 class="mt-8 mb-4 text-lg font-semibold">{{ t('locations.problems_heading') }}</h2>

      <p v-if="problemsStore.errors.list" class="text-red-600" role="alert">{{ problemsStore.errors.list }}</p>
      <p v-else-if="!problemsStore.loading.list && !problemsStore.list.length">{{ t('problems.none_found') }}</p>

      <div v-else class="grid gap-4">
        <ProblemCard v-for="problem in problemsStore.list" :key="problem.id" :problem="problem" />
      </div>

      <Pagination v-if="problemsStore.meta" :meta="problemsStore.meta" @change="goToPage" />
    </template>
  </div>
</template>
