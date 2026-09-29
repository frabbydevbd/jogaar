<script setup>
/**
 * Renders the `feedback` array exactly as the backend shaped it for this
 * viewer — anonymous {id, feedback_text, created_at} for the public,
 * {id, feedback_text, user:{id,name}, created_at} for the solution's own
 * owner. No "Anonymous" label is invented when `user` is absent — the
 * design doc's public shape simply omits authorship, it isn't a named
 * anonymous entity. See docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §10/§18.
 */
const { t, locale } = useI18n()

const props = defineProps({
  solution: { type: Object, required: true },
})

const hasMore = computed(() => (props.solution.feedback_count ?? 0) > (props.solution.feedback?.length ?? 0))

function formatDate(value) {
  if (!value) return ''
  return new Date(value).toLocaleDateString(locale.value === 'bn' ? 'bn-BD' : 'en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  })
}
</script>

<template>
  <section>
    <h2 class="font-semibold mb-3">{{ t('solutions.feedback.section_title', { count: solution.feedback_count ?? 0 }) }}</h2>

    <p v-if="!solution.feedback?.length" class="text-sm text-gray-600">{{ t('solutions.feedback.none_yet') }}</p>

    <ul v-else class="flex flex-col gap-3">
      <li v-for="item in solution.feedback" :key="item.id" class="rounded-md border border-gray-200 p-3">
        <p class="whitespace-pre-line text-sm">{{ item.feedback_text }}</p>
        <p class="mt-1 text-xs text-gray-500">
          <span v-if="item.user">{{ t('solutions.feedback.by', { name: item.user.name }) }} &middot; </span>
          {{ formatDate(item.created_at) }}
        </p>
      </li>
    </ul>

    <p v-if="hasMore" class="mt-2 text-xs text-gray-500">
      {{ t('solutions.feedback.showing_latest', { count: solution.feedback.length, total: solution.feedback_count }) }}
    </p>
  </section>
</template>
