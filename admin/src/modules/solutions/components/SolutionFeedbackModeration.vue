<script setup>
import { useSolutionsStore } from '../stores/solutions'

const props = defineProps({
  solutionId: { type: [String, Number], required: true },
  feedback: { type: Array, default: () => [] },
})

const solutionsStore = useSolutionsStore()

function toggleStatus(item) {
  const next = item.status === 'visible' ? 'hidden' : 'visible'
  solutionsStore.updateFeedbackStatus(props.solutionId, item.id, next)
}
</script>

<template>
  <section>
    <h2 class="font-semibold mb-2">Feedback</h2>

    <ul v-if="feedback.length" class="flex flex-col gap-2">
      <li v-for="item in feedback" :key="item.id" class="flex items-start justify-between gap-2 rounded-md border border-gray-200 p-2 text-sm">
        <div>
          <span class="mr-2 rounded-full px-2 py-0.5 text-xs" :class="item.status === 'visible' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-600'">{{ item.status }}</span>
          <span class="text-gray-500">{{ item.user?.name }} ({{ item.user?.email || item.user?.phone || '—' }})</span>
          <p class="mt-1">{{ item.feedback_text }}</p>
        </div>
        <button
          type="button"
          :disabled="solutionsStore.loading.feedbackStatus"
          class="shrink-0 rounded-md bg-gray-900 px-2 py-1 text-xs text-white hover:bg-gray-800 disabled:opacity-60"
          @click="toggleStatus(item)"
        >
          {{ item.status === 'visible' ? 'Hide' : 'Unhide' }}
        </button>
      </li>
    </ul>
    <p v-else class="text-sm text-gray-500">No feedback yet.</p>

    <p v-if="solutionsStore.errors.feedbackStatus" class="text-red-600 text-sm mt-2" role="alert">{{ solutionsStore.errors.feedbackStatus }}</p>
  </section>
</template>
