<script setup>
import { breadcrumbJsonLd, jsonLdScript } from '~/utils/seo'
import Pagination from '~/components/ui/Pagination.vue'
import ProblemCard from '~/modules/problems/components/ProblemCard.vue'
import BackLink from '~/components/ui/BackLink.vue'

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

const localePath = useLocalePath()

// "Dhaka" is both a division and a district — the type in the title and
// description keeps every location page distinct.
const locationType = computed(() => t(`seo.location_types.${commonStore.currentLocation?.type}`))

useSeoMeta({
  title: () => t('seo.location_title', { name: displayName(commonStore.currentLocation), type: locationType.value }),
  description: () => t('seo.location_description', { name: displayName(commonStore.currentLocation), type: locationType.value }),
})

useHead({
  script: () => [
    jsonLdScript('breadcrumbs', breadcrumbJsonLd(config.public.siteUrl, [
      { name: t('nav.site_name'), path: localePath('/') },
      commonStore.currentLocation?.parent && { name: displayName(commonStore.currentLocation.parent), path: localePath(`/locations/${commonStore.currentLocation.parent.slug}`) },
      { name: displayName(commonStore.currentLocation), path: route.path },
    ])),
  ],
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${route.path}` }],
})
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <template v-if="commonStore.currentLocation">
      <BackLink v-if="commonStore.currentLocation.parent" :to="$localePath(`/locations/${commonStore.currentLocation.parent.slug}`)">{{ displayName(commonStore.currentLocation.parent) }}</BackLink>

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
