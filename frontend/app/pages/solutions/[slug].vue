<script setup>
import SolutionFeedbackForm from '~/modules/solutions/components/SolutionFeedbackForm.vue'
import SolutionFeedbackList from '~/modules/solutions/components/SolutionFeedbackList.vue'
import SolutionSignalButtons from '~/modules/solutions/components/SolutionSignalButtons.vue'

const { t, locale } = useI18n()
const route = useRoute()
const config = useRuntimeConfig()
const solutionsStore = useSolutionsStore()

const result = await solutionsStore.fetchSolution(route.params.slug)

if (!result.success) {
  throw createError({ statusCode: 404, statusMessage: t('solutions.not_found') })
}

const displayTitle = computed(() => (locale.value === 'bn' ? solutionsStore.current?.title_bn || solutionsStore.current?.title : solutionsStore.current?.title))
const displayDescription = computed(() => (locale.value === 'bn' ? solutionsStore.current?.description_bn || solutionsStore.current?.description : solutionsStore.current?.description))

const publishedDate = computed(() => {
  if (!solutionsStore.current?.published_at) return ''
  return new Date(solutionsStore.current.published_at).toLocaleDateString(locale.value === 'bn' ? 'bn-BD' : 'en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  })
})

useSeoMeta({
  title: () => displayTitle.value,
  description: () => displayDescription.value,
})

// Flat, non-nested URL — see docs/SOLUTION_DOMAIN_DESIGN.md §21 (same
// convention as /problems/{slug}'s own canonical, docs/PROBLEM_DISCOVERY_DESIGN.md §13).
useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}/solutions/${route.params.slug}` }],
})
</script>

<template>
  <div class="max-w-2xl mx-auto px-4 py-8">
    <template v-if="solutionsStore.current">
      <p class="mb-4">
        <NuxtLink :to="`/problems/${solutionsStore.current.problem.slug}`" class="text-emerald-700 hover:underline">
          &larr; {{ t('solutions.back_to_problem') }}
        </NuxtLink>
      </p>

      <h1 class="text-2xl font-semibold">{{ displayTitle }}</h1>

      <p class="mt-2 text-sm text-gray-600">
        {{ t('solutions.by', { name: solutionsStore.current.user.name }) }}
        <span v-if="publishedDate">&middot; {{ publishedDate }}</span>
      </p>

      <p class="mt-4 whitespace-pre-line">{{ displayDescription }}</p>

      <div v-if="solutionsStore.current.website_url || solutionsStore.current.demo_url" class="mt-6 flex flex-wrap gap-3">
        <a
          v-if="solutionsStore.current.website_url"
          :href="solutionsStore.current.website_url"
          target="_blank"
          rel="noopener noreferrer"
          class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700"
        >
          {{ t('solutions.visit_website') }} <span class="sr-only">{{ t('solutions.opens_new_tab') }}</span>
        </a>
        <a
          v-if="solutionsStore.current.demo_url"
          :href="solutionsStore.current.demo_url"
          target="_blank"
          rel="noopener noreferrer"
          class="rounded-md border border-gray-300 px-4 py-1.5 text-sm font-medium text-gray-700 hover:border-emerald-500"
        >
          {{ t('solutions.view_demo') }} <span class="sr-only">{{ t('solutions.opens_new_tab') }}</span>
        </a>
      </div>

      <div class="mt-8 rounded-md border border-gray-200 p-4">
        <h2 class="font-semibold mb-1">{{ t('solutions.related_problem') }}</h2>
        <NuxtLink :to="`/problems/${solutionsStore.current.problem.slug}`" class="text-emerald-700 hover:underline">
          {{ solutionsStore.current.problem.title }}
        </NuxtLink>
      </div>

      <div class="mt-6">
        <SolutionSignalButtons :solution="solutionsStore.current" />
      </div>

      <div class="mt-6">
        <SolutionFeedbackList :solution="solutionsStore.current" />
      </div>

      <div class="mt-4">
        <SolutionFeedbackForm :solution="solutionsStore.current" />
      </div>
    </template>
  </div>
</template>
