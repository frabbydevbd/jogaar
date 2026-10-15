<script setup>
import Pagination from '~/components/ui/Pagination.vue'
import ProblemCard from '~/modules/problems/components/ProblemCard.vue'

const { t, locale } = useI18n()
const route = useRoute()
const router = useRouter()
const config = useRuntimeConfig()
const commonStore = useCommonStore()
const problemsStore = useProblemsStore()

const result = await commonStore.fetchIndustryBySlug(route.params.slug)

if (!result.success) {
  throw createError({ statusCode: 404, statusMessage: t('industries.not_found') })
}

const page = ref(Number(route.query.page) || 1)

await problemsStore.fetchProblems({ industry_id: commonStore.currentIndustry.id, page: page.value })

function goToPage(newPage) {
  page.value = newPage
  router.push({ query: { page: newPage } })
  problemsStore.fetchProblems({ industry_id: commonStore.currentIndustry.id, page: newPage })
}

function displayName(item) {
  return locale.value === 'bn' ? item.name_bn || item.name : item.name
}

function displayDescription(item) {
  return locale.value === 'bn' ? item.description_bn || item.description : item.description
}

useSeoMeta({
  title: () => displayName(commonStore.currentIndustry),
  description: () => displayDescription(commonStore.currentIndustry),
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}/industries/${route.params.slug}` }],
})
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <template v-if="commonStore.currentIndustry">
      <h1 class="text-2xl font-semibold">{{ displayName(commonStore.currentIndustry) }}</h1>

      <p v-if="displayDescription(commonStore.currentIndustry)" class="mt-2 text-gray-600">
        {{ displayDescription(commonStore.currentIndustry) }}
      </p>

      <h2 class="mt-8 mb-4 text-lg font-semibold">{{ t('industries.problems_heading') }}</h2>

      <p v-if="problemsStore.errors.list" class="text-red-600" role="alert">{{ problemsStore.errors.list }}</p>
      <p v-else-if="!problemsStore.loading.list && !problemsStore.list.length">{{ t('problems.none_found') }}</p>

      <div v-else class="grid gap-4">
        <ProblemCard v-for="problem in problemsStore.list" :key="problem.id" :problem="problem" />
      </div>

      <Pagination v-if="problemsStore.meta" :meta="problemsStore.meta" @change="goToPage" />
    </template>
  </div>
</template>
