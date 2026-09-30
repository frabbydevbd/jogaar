<script setup>
import { onMounted } from 'vue'
import { useDashboardStore } from '../stores/dashboard'

const dashboardStore = useDashboardStore()

onMounted(() => {
  dashboardStore.fetchDashboard()
})

const STATUS_LABELS = {
  draft: 'Draft',
  pending_review: 'Pending review',
  published: 'Published',
  rejected: 'Rejected',
  archived: 'Archived',
}

const SIGNAL_LABELS = {
  have_problem: 'Have problem',
  need_solution: 'Need solution',
  willing_to_pay: 'Willing to pay',
}
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold mb-4">Dashboard</h1>

    <p v-if="dashboardStore.loading" class="text-gray-600">Loading…</p>
    <p v-else-if="dashboardStore.error" class="text-red-600" role="alert">{{ dashboardStore.error }}</p>

    <template v-else-if="dashboardStore.summary">
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
        <div class="rounded-md border border-gray-200 p-4">
          <dt class="text-sm text-gray-500">Total users</dt>
          <dd class="text-2xl font-semibold">{{ dashboardStore.summary.total_users }}</dd>
        </div>
        <div class="rounded-md border border-gray-200 p-4">
          <dt class="text-sm text-gray-500">Total problems</dt>
          <dd class="text-2xl font-semibold">{{ dashboardStore.summary.total_problems }}</dd>
        </div>
        <div class="rounded-md border border-gray-200 p-4">
          <dt class="text-sm text-gray-500">Validated problems</dt>
          <dd class="text-2xl font-semibold">{{ dashboardStore.summary.validated_problems }}</dd>
        </div>
        <div class="rounded-md border border-gray-200 p-4">
          <dt class="text-sm text-gray-500">Unique builders</dt>
          <dd class="text-2xl font-semibold">{{ dashboardStore.summary.unique_builders }}</dd>
        </div>
      </div>

      <div class="grid gap-8 sm:grid-cols-2 mb-8">
        <section>
          <h2 class="font-semibold mb-2">Problems by status</h2>
          <dl class="flex flex-col gap-1 text-sm">
            <div v-for="(count, status) in dashboardStore.summary.problems_by_status" :key="status" class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">{{ STATUS_LABELS[status] ?? status }}</dt>
              <dd class="font-semibold">{{ count }}</dd>
            </div>
          </dl>
        </section>

        <section>
          <h2 class="font-semibold mb-2">Solutions by status</h2>
          <dl class="flex flex-col gap-1 text-sm">
            <div v-for="(count, status) in dashboardStore.summary.solutions_by_status" :key="status" class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">{{ STATUS_LABELS[status] ?? status }}</dt>
              <dd class="font-semibold">{{ count }}</dd>
            </div>
          </dl>
        </section>

        <section>
          <h2 class="font-semibold mb-2">Validation signals</h2>
          <dl class="flex flex-col gap-1 text-sm">
            <div v-for="(count, type) in dashboardStore.summary.validation_totals" :key="type" class="flex justify-between border-b border-gray-100 py-1">
              <dt class="text-gray-600">{{ SIGNAL_LABELS[type] ?? type }}</dt>
              <dd class="font-semibold">{{ count }}</dd>
            </div>
          </dl>
        </section>
      </div>

      <div class="grid gap-8 sm:grid-cols-2">
        <section>
          <h2 class="font-semibold mb-2">Top categories</h2>
          <p v-if="!dashboardStore.summary.top_categories.length" class="text-sm text-gray-500">No published problems yet.</p>
          <table v-else class="w-full text-sm">
            <thead>
              <tr class="text-left text-gray-500">
                <th class="py-1">Category</th>
                <th class="py-1 text-right">Problems</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in dashboardStore.summary.top_categories" :key="row.id" class="border-t border-gray-100">
                <td class="py-1">{{ row.name }}</td>
                <td class="py-1 text-right font-semibold">{{ row.count }}</td>
              </tr>
            </tbody>
          </table>
        </section>

        <section>
          <h2 class="font-semibold mb-2">Top locations</h2>
          <p v-if="!dashboardStore.summary.top_locations.length" class="text-sm text-gray-500">No published problems yet.</p>
          <table v-else class="w-full text-sm">
            <thead>
              <tr class="text-left text-gray-500">
                <th class="py-1">Location</th>
                <th class="py-1 text-right">Problems</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in dashboardStore.summary.top_locations" :key="row.id" class="border-t border-gray-100">
                <td class="py-1">{{ row.name }}</td>
                <td class="py-1 text-right font-semibold">{{ row.count }}</td>
              </tr>
            </tbody>
          </table>
        </section>
      </div>
    </template>
  </div>
</template>
