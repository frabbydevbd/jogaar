<script setup>
import { onMounted } from 'vue'
import { useProblemsStore } from '../stores/problems'

const props = defineProps({
  problemId: { type: [String, Number], required: true },
})

const problemsStore = useProblemsStore()

// Only fields with a non-null suggested value are worth an "accept" button.
function suggestedFields(job) {
  return Object.entries(job.output_payload?.suggestions || {}).filter(([, value]) => value !== null && value !== '')
}

onMounted(() => problemsStore.fetchAiSuggestions(props.problemId))
</script>

<template>
  <section>
    <div class="flex items-center justify-between mb-2">
      <h2 class="font-semibold">AI Suggestions</h2>
      <button
        type="button"
        :disabled="problemsStore.loading.aiRun"
        class="rounded-md bg-gray-900 px-3 py-1 text-xs font-medium text-white hover:bg-gray-800 disabled:opacity-60"
        @click="problemsStore.runAiSuggestions(problemId)"
      >
        {{ problemsStore.loading.aiRun ? 'Running…' : 'Re-run AI' }}
      </button>
    </div>

    <p v-if="problemsStore.loading.ai">Loading…</p>
    <p v-else-if="problemsStore.errors.ai" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.ai }}</p>
    <p v-else-if="!problemsStore.aiSuggestions.length" class="text-sm text-gray-500">No AI suggestions yet.</p>

    <div v-for="job in problemsStore.aiSuggestions" :key="job.id" class="mb-3 rounded-md border border-gray-200 p-3">
      <div class="mb-2 flex items-center gap-2 text-xs text-gray-500">
        <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-medium text-emerald-800">AI suggested</span>
        <span>{{ job.request_type }} — {{ new Date(job.created_at).toLocaleString() }}</span>
      </div>

      <ul class="flex flex-col gap-1 text-sm">
        <li v-for="[field, value] in suggestedFields(job)" :key="field" class="flex items-center justify-between gap-2">
          <span><strong>{{ field }}</strong>: {{ value }}</span>
          <button
            type="button"
            :disabled="problemsStore.loading.aiAccept"
            class="shrink-0 rounded-md bg-emerald-600 px-2 py-0.5 text-xs font-medium text-white hover:bg-emerald-700 disabled:opacity-60"
            @click="problemsStore.acceptAiSuggestion(problemId, field)"
          >
            Accept
          </button>
        </li>
      </ul>
    </div>
    <p v-if="problemsStore.errors.aiAccept" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.aiAccept }}</p>
  </section>
</template>
