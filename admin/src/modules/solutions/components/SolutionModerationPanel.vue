<script setup>
import { useSolutionsStore } from '../stores/solutions'

const props = defineProps({
  solution: { type: Object, required: true },
})

const solutionsStore = useSolutionsStore()

function publish() {
  solutionsStore.publish(props.solution.id)
}

function reject() {
  solutionsStore.reject(props.solution.id)
}

function archive() {
  solutionsStore.archive(props.solution.id)
}
</script>

<template>
  <section class="rounded-md border border-gray-200 p-3">
    <h2 class="font-semibold mb-2">Moderation</h2>

    <div v-if="solution.status === 'pending_review'" class="flex flex-wrap gap-2">
      <button
        type="button"
        :disabled="solutionsStore.loading.publish"
        class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-60"
        @click="publish"
      >
        Publish
      </button>
      <button
        type="button"
        :disabled="solutionsStore.loading.reject"
        class="rounded-md bg-red-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-60"
        @click="reject"
      >
        Reject
      </button>
    </div>

    <button
      v-else-if="solution.status === 'published'"
      type="button"
      :disabled="solutionsStore.loading.archive"
      class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60"
      @click="archive"
    >
      Archive
    </button>

    <p v-else class="text-sm text-gray-500">
      No moderation action available for a "{{ solution.status }}" solution.
    </p>

    <p v-if="solutionsStore.errors.publish" class="text-red-600 text-sm mt-2" role="alert">{{ solutionsStore.errors.publish }}</p>
    <p v-if="solutionsStore.errors.reject" class="text-red-600 text-sm mt-2" role="alert">{{ solutionsStore.errors.reject }}</p>
    <p v-if="solutionsStore.errors.archive" class="text-red-600 text-sm mt-2" role="alert">{{ solutionsStore.errors.archive }}</p>
  </section>
</template>
