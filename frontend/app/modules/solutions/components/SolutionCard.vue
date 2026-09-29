<script setup>
/**
 * The Problem detail page's per-Solution summary card — only the fields
 * SolutionService::listPublicForProblem() actually returns. Never shows
 * status, quality/validation score, or builder-commitment state — a
 * published Solution is not "verified," "best," or "solved," see
 * docs/SOLUTION_DOMAIN_DESIGN.md §4/§15.
 */
const { locale, t } = useI18n()

const props = defineProps({
  solution: { type: Object, required: true },
})

const displayTitle = computed(() => (locale.value === 'bn' ? props.solution.title_bn || props.solution.title : props.solution.title))
</script>

<template>
  <NuxtLink
    :to="`/solutions/${solution.slug}`"
    class="block rounded-lg border border-gray-200 p-4 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500"
  >
    <h3 class="font-semibold text-gray-900">{{ displayTitle }}</h3>
    <p class="mt-1 text-sm text-gray-600">{{ t('solutions.card.by', { name: solution.user.name }) }}</p>
    <div class="mt-2 flex flex-wrap gap-2 text-xs text-gray-500">
      <span v-if="solution.website_url" class="rounded-full bg-gray-100 px-2 py-0.5">{{ t('solutions.card.has_website') }}</span>
      <span v-if="solution.demo_url" class="rounded-full bg-gray-100 px-2 py-0.5">{{ t('solutions.card.has_demo') }}</span>
    </div>
    <span class="mt-3 inline-block text-sm font-medium text-emerald-700">{{ t('solutions.view_solution') }} &rarr;</span>
  </NuxtLink>
</template>
