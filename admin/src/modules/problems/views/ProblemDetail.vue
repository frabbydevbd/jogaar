<script setup>
import { onMounted } from 'vue'
import ProblemBuilders from '../components/ProblemBuilders.vue'
import ProblemComments from '../components/ProblemComments.vue'
import ProblemEvidenceList from '../components/ProblemEvidenceList.vue'
import ProblemModerationPanel from '../components/ProblemModerationPanel.vue'
import ProblemRawSubmission from '../components/ProblemRawSubmission.vue'
import ProblemReportsList from '../components/ProblemReportsList.vue'
import ProblemStructuredData from '../components/ProblemStructuredData.vue'
import ProblemSuggestions from '../components/ProblemSuggestions.vue'
import { useProblemsStore } from '../stores/problems'

const props = defineProps({
  id: { type: [String, Number], required: true },
})

const problemsStore = useProblemsStore()

onMounted(() => problemsStore.fetchProblem(props.id))
</script>

<template>
  <div>
    <p class="mb-4">
      <RouterLink to="/problems" class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded">
        &larr; Back to problems
      </RouterLink>
    </p>

    <p v-if="problemsStore.loading.detail">Loading…</p>
    <p v-else-if="problemsStore.errors.detail" class="text-red-600" role="alert">{{ problemsStore.errors.detail }}</p>

    <div v-else-if="problemsStore.current" class="flex flex-col gap-6">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">{{ problemsStore.current.title || '(untitled)' }}</h1>
        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium">{{ problemsStore.current.status }}</span>
      </div>
      <p class="text-sm text-gray-500">Submitted by {{ problemsStore.current.user?.name }} ({{ problemsStore.current.user?.email || problemsStore.current.user?.phone || '—' }})</p>

      <ProblemRawSubmission :raw-submission="problemsStore.current.raw_submission" />
      <ProblemSuggestions :problem="problemsStore.current" />
      <ProblemStructuredData :problem="problemsStore.current" />
      <ProblemEvidenceList :problem-id="problemsStore.current.id" :evidence="problemsStore.current.evidence || []" />
      <ProblemReportsList :reports="problemsStore.current.reports || []" />
      <ProblemBuilders :builders="problemsStore.current.builders || []" :builder-count="problemsStore.current.builder_count || 0" />
      <ProblemComments :problem-id="problemsStore.current.id" />
      <ProblemModerationPanel :problem="problemsStore.current" />
    </div>
  </div>
</template>
