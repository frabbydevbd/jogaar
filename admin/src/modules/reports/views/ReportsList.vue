<script setup>
import { onMounted, reactive } from 'vue'
import { RouterLink } from 'vue-router'
import Pagination from '../../../components/ui/Pagination.vue'
import { useReportsStore } from '../stores/reports'

const reportsStore = useReportsStore()

const filters = reactive({ status: 'open', page: 1 })

function load() {
  reportsStore.fetchReports(filters)
}

function applyFilters() {
  filters.page = 1
  load()
}

function updateStatus(report, status) {
  reportsStore.updateStatus(report.id, status)
}

onMounted(load)
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold mb-4">Reports</h1>

    <form class="flex flex-wrap gap-2 mb-4" @submit.prevent="applyFilters">
      <label class="sr-only" for="report-status-filter">Filter by status</label>
      <select
        id="report-status-filter"
        v-model="filters.status"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All statuses</option>
        <option value="open">open</option>
        <option value="reviewed">reviewed</option>
        <option value="dismissed">dismissed</option>
      </select>

      <button
        type="submit"
        :disabled="reportsStore.loading.list"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ reportsStore.loading.list ? 'Loading…' : 'Filter' }}
      </button>
    </form>

    <p v-if="reportsStore.errors.list" class="text-red-600" role="alert">{{ reportsStore.errors.list }}</p>

    <table v-else-if="!reportsStore.loading.list && reportsStore.list.length" class="w-full border-collapse text-sm">
      <thead>
        <tr class="text-left border-b border-gray-200">
          <th class="py-2 pr-2">Problem</th>
          <th class="py-2 pr-2">Reporter</th>
          <th class="py-2 pr-2">Reason</th>
          <th class="py-2 pr-2">Status</th>
          <th class="py-2 pr-2">Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="report in reportsStore.list" :key="report.id" class="border-b border-gray-100">
          <td class="py-2 pr-2">
            <RouterLink
              v-if="report.problem"
              :to="`/problems/${report.problem.id}`"
              class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded"
            >
              {{ report.problem.title || `#${report.problem.id}` }}
            </RouterLink>
          </td>
          <td class="py-2 pr-2">{{ report.user?.name }}</td>
          <td class="py-2 pr-2">{{ report.reason }}</td>
          <td class="py-2 pr-2">{{ report.status }}</td>
          <td class="py-2 pr-2">
            <div v-if="report.status === 'open'" class="flex gap-2">
              <button
                type="button"
                :disabled="reportsStore.loading.status"
                class="rounded-md bg-emerald-600 px-2 py-1 text-xs text-white hover:bg-emerald-700 disabled:opacity-60"
                @click="updateStatus(report, 'reviewed')"
              >
                Mark reviewed
              </button>
              <button
                type="button"
                :disabled="reportsStore.loading.status"
                class="rounded-md bg-gray-900 px-2 py-1 text-xs text-white hover:bg-gray-800 disabled:opacity-60"
                @click="updateStatus(report, 'dismissed')"
              >
                Dismiss
              </button>
            </div>
          </td>
        </tr>
      </tbody>
    </table>

    <p v-else-if="!reportsStore.loading.list">No reports found.</p>

    <Pagination v-if="reportsStore.meta" :meta="reportsStore.meta" @change="(page) => { filters.page = page; load() }" />
  </div>
</template>
