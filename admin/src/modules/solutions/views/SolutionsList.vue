<script setup>
import { onMounted, reactive } from 'vue'
import { RouterLink } from 'vue-router'
import Pagination from '../../../components/ui/Pagination.vue'
import { useSolutionsStore } from '../stores/solutions'

const solutionsStore = useSolutionsStore()

// No search filter — SolutionService::listAdmin() only supports a status
// filter + pagination server-side (confirmed by reading the actual
// service), so no client-side search box is added here.
const filters = reactive({ status: '', page: 1 })

function load() {
  solutionsStore.fetchSolutions(filters)
}

function applyFilters() {
  filters.page = 1
  load()
}

onMounted(load)
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold mb-4">Solutions</h1>

    <form class="flex flex-wrap gap-2 mb-4" @submit.prevent="applyFilters">
      <label class="sr-only" for="solution-status-filter">Filter by status</label>
      <select
        id="solution-status-filter"
        v-model="filters.status"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All statuses</option>
        <option value="draft">draft</option>
        <option value="pending_review">pending_review</option>
        <option value="published">published</option>
        <option value="rejected">rejected</option>
        <option value="archived">archived</option>
      </select>

      <button
        type="submit"
        :disabled="solutionsStore.loading.list"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ solutionsStore.loading.list ? 'Loading…' : 'Filter' }}
      </button>
    </form>

    <p v-if="solutionsStore.errors.list" class="text-red-600" role="alert">{{ solutionsStore.errors.list }}</p>

    <table v-else-if="!solutionsStore.loading.list && solutionsStore.list.length" class="w-full border-collapse text-sm">
      <thead>
        <tr class="text-left border-b border-gray-200">
          <th class="py-2 pr-2">Title</th>
          <th class="py-2 pr-2">Problem</th>
          <th class="py-2 pr-2">Owner</th>
          <th class="py-2 pr-2">Status</th>
          <th class="py-2 pr-2">Submitted</th>
          <th class="py-2 pr-2">Published</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="solution in solutionsStore.list" :key="solution.id" class="border-b border-gray-100">
          <td class="py-2 pr-2">
            <RouterLink
              :to="`/solutions/${solution.id}`"
              class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded"
            >
              {{ solution.title }}
            </RouterLink>
          </td>
          <td class="py-2 pr-2">
            <RouterLink
              v-if="solution.problem"
              :to="`/problems/${solution.problem.id}`"
              class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded"
            >
              {{ solution.problem.title || `#${solution.problem.id}` }}
            </RouterLink>
          </td>
          <td class="py-2 pr-2">{{ solution.user?.name || '—' }}</td>
          <td class="py-2 pr-2">{{ solution.status }}</td>
          <td class="py-2 pr-2">{{ new Date(solution.created_at).toLocaleDateString() }}</td>
          <td class="py-2 pr-2">{{ solution.published_at ? new Date(solution.published_at).toLocaleDateString() : '—' }}</td>
        </tr>
      </tbody>
    </table>

    <p v-else-if="!solutionsStore.loading.list">No solutions found.</p>

    <Pagination v-if="solutionsStore.meta" :meta="solutionsStore.meta" @change="(page) => { filters.page = page; load() }" />
  </div>
</template>
