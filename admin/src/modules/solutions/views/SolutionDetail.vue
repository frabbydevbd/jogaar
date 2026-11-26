<script setup>
import { onMounted } from 'vue'
import SolutionFeedbackModeration from '../components/SolutionFeedbackModeration.vue'
import SolutionModerationPanel from '../components/SolutionModerationPanel.vue'
import SolutionSignalSummary from '../components/SolutionSignalSummary.vue'
import { useSolutionsStore } from '../stores/solutions'

const props = defineProps({
  id: { type: [String, Number], required: true },
})

const solutionsStore = useSolutionsStore()

onMounted(() => solutionsStore.fetchSolution(props.id))
</script>

<template>
  <div>
    <p class="mb-4">
      <RouterLink to="/solutions" class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded">
        &larr; Back to solutions
      </RouterLink>
    </p>

    <p v-if="solutionsStore.loading.detail">Loading…</p>
    <p v-else-if="solutionsStore.errors.detail" class="text-red-600" role="alert">{{ solutionsStore.errors.detail }}</p>

    <div v-else-if="solutionsStore.current" class="flex flex-col gap-6">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">{{ solutionsStore.current.title }}</h1>
        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium">{{ solutionsStore.current.status }}</span>
      </div>
      <p class="text-sm text-gray-500">
        Submitted by {{ solutionsStore.current.user?.name }} ({{ solutionsStore.current.user?.email || solutionsStore.current.user?.phone || '—' }})
        for
        <RouterLink
          v-if="solutionsStore.current.problem"
          :to="`/problems/${solutionsStore.current.problem.id}`"
          class="text-emerald-700 hover:underline"
        >
          {{ solutionsStore.current.problem.title || `#${solutionsStore.current.problem.id}` }}
        </RouterLink>
      </p>

      <section>
        <h2 class="font-semibold mb-2">Description</h2>
        <p class="whitespace-pre-line text-sm">{{ solutionsStore.current.description }}</p>
      </section>

      <section v-if="solutionsStore.current.website_url || solutionsStore.current.demo_url">
        <h2 class="font-semibold mb-2">Links</h2>
        <ul class="flex flex-col gap-1 text-sm">
          <li v-if="solutionsStore.current.website_url">
            <a :href="solutionsStore.current.website_url" target="_blank" rel="noopener" class="text-emerald-700 hover:underline">
              {{ solutionsStore.current.website_url }}
            </a>
          </li>
          <li v-if="solutionsStore.current.demo_url">
            <a :href="solutionsStore.current.demo_url" target="_blank" rel="noopener" class="text-emerald-700 hover:underline">
              {{ solutionsStore.current.demo_url }}
            </a>
          </li>
        </ul>
      </section>

      <SolutionSignalSummary
        :signal-summary="solutionsStore.current.signal_summary"
        :would-pay-prices="solutionsStore.current.would_pay_prices || []"
      />
      <SolutionFeedbackModeration :solution-id="solutionsStore.current.id" :feedback="solutionsStore.current.feedback || []" />
      <SolutionModerationPanel :solution="solutionsStore.current" />
    </div>
  </div>
</template>
