<script setup>
import { onMounted } from 'vue'
import { useAnalyticsStore } from '../stores/analytics'

const analyticsStore = useAnalyticsStore()

const RANGES = [
  { days: 7, label: 'Last 7 days' },
  { days: 30, label: 'Last 30 days' },
  { days: 90, label: 'Last 90 days' },
]

onMounted(() => {
  analyticsStore.fetchAnalytics()
})

function selectRange(days) {
  analyticsStore.fetchAnalytics(days)
}
</script>

<template>
  <div>
    <div class="flex items-center justify-between mb-4">
      <h1 class="text-xl font-semibold">Analytics</h1>

      <div class="flex gap-1 rounded-md border border-gray-200 p-1">
        <button
          v-for="range in RANGES"
          :key="range.days"
          type="button"
          class="rounded px-3 py-1 text-sm font-medium"
          :class="analyticsStore.days === range.days ? 'bg-emerald-600 text-white' : 'text-gray-600 hover:bg-gray-50'"
          @click="selectRange(range.days)"
        >
          {{ range.label }}
        </button>
      </div>
    </div>

    <p v-if="analyticsStore.loading" class="text-gray-600">Loading…</p>
    <p v-else-if="analyticsStore.error" class="text-red-600" role="alert">{{ analyticsStore.error }}</p>

    <template v-else-if="analyticsStore.summary">
      <p class="text-sm text-gray-500 mb-4">
        {{ analyticsStore.summary.from }} &ndash; {{ analyticsStore.summary.to }}
      </p>

      <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
        <div class="rounded-md border border-gray-200 p-4">
          <dt class="text-sm text-gray-500">Total users</dt>
          <dd class="text-2xl font-semibold">{{ analyticsStore.summary.total_users }}</dd>
        </div>
        <div class="rounded-md border border-gray-200 p-4">
          <dt class="text-sm text-gray-500">New users</dt>
          <dd class="text-2xl font-semibold">{{ analyticsStore.summary.new_users }}</dd>
        </div>
        <div class="rounded-md border border-gray-200 p-4">
          <dt class="text-sm text-gray-500">Active users</dt>
          <dd class="text-2xl font-semibold">{{ analyticsStore.summary.active_users }}</dd>
        </div>
        <div class="rounded-md border border-gray-200 p-4">
          <dt class="text-sm text-gray-500">New problems</dt>
          <dd class="text-2xl font-semibold">{{ analyticsStore.summary.new_problems }}</dd>
        </div>
      </div>

      <div class="grid gap-8 sm:grid-cols-2 mb-8">
        <section>
          <h2 class="font-semibold mb-2">Problems</h2>
          <dl class="flex flex-col gap-1 text-sm">
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Submitted for review</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.problems_submitted_for_review }}</dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Published</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.published_problems }}</dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Viewed</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.problem_views }}</dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Searched</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.problem_searches }}</dd>
            </div>
          </dl>
        </section>

        <section>
          <h2 class="font-semibold mb-2">Solutions</h2>
          <dl class="flex flex-col gap-1 text-sm">
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Created</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.new_solutions }}</dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Submitted for review</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.solutions_submitted_for_review }}</dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Published</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.published_solutions }}</dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Viewed</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.solution_views }}</dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Searched</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.solution_searches }}</dd>
            </div>
          </dl>
        </section>

        <section>
          <h2 class="font-semibold mb-2">Validations</h2>
          <dl class="flex flex-col gap-1 text-sm">
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Created</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.validations.created }}</dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Retracted</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.validations.retracted }}</dd>
            </div>
          </dl>
        </section>

        <section>
          <h2 class="font-semibold mb-2">Builder commitments</h2>
          <dl class="flex flex-col gap-1 text-sm">
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Created</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.builder_commitments.created }}</dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Retracted</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.builder_commitments.retracted }}</dd>
            </div>
          </dl>
        </section>

        <section>
          <h2 class="font-semibold mb-2">Solution signals</h2>
          <dl class="flex flex-col gap-1 text-sm">
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Created</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.solution_signals.created }}</dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Retracted</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.solution_signals.retracted }}</dd>
            </div>
          </dl>
        </section>

        <section>
          <h2 class="font-semibold mb-2">Solution feedback</h2>
          <dl class="flex flex-col gap-1 text-sm">
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Created</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.solution_feedback.created }}</dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Deleted</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.solution_feedback.deleted }}</dd>
            </div>
          </dl>
        </section>

        <section>
          <h2 class="font-semibold mb-2">Comments</h2>
          <dl class="flex flex-col gap-1 text-sm">
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Created</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.comments.created }}</dd>
            </div>
            <div class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">Deleted</dt>
              <dd class="font-semibold">{{ analyticsStore.summary.comments.deleted }}</dd>
            </div>
          </dl>
        </section>
      </div>
    </template>
  </div>
</template>
