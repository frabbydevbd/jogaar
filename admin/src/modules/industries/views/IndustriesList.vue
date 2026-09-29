<script setup>
import { onMounted, reactive } from 'vue'
import { RouterLink } from 'vue-router'
import Pagination from '../../../components/ui/Pagination.vue'
import StatusBadge from '../../../components/ui/StatusBadge.vue'
import { useIndustriesStore } from '../stores/industries'

const industriesStore = useIndustriesStore()

const filters = reactive({ search: '', status: '', page: 1 })

function load() {
  industriesStore.fetchIndustries(filters)
}

function applyFilters() {
  filters.page = 1
  load()
}

onMounted(load)
</script>

<template>
  <div>
    <div class="flex items-center justify-between mb-4">
      <h1 class="text-xl font-semibold">Industries</h1>
      <RouterLink
        to="/industries/new"
        class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        New Industry
      </RouterLink>
    </div>

    <form class="flex flex-wrap gap-2 mb-4" @submit.prevent="applyFilters">
      <label class="sr-only" for="industry-search">Search name</label>
      <input
        id="industry-search"
        v-model="filters.search"
        type="text"
        placeholder="Search name"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />

      <label class="sr-only" for="industry-status-filter">Filter by status</label>
      <select
        id="industry-status-filter"
        v-model="filters.status"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All statuses</option>
        <option value="active">active</option>
        <option value="inactive">inactive</option>
      </select>

      <button
        type="submit"
        :disabled="industriesStore.loading.list"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ industriesStore.loading.list ? 'Loading…' : 'Filter' }}
      </button>
    </form>

    <p v-if="industriesStore.errors.list" class="text-red-600" role="alert">{{ industriesStore.errors.list }}</p>

    <table v-else-if="!industriesStore.loading.list && industriesStore.list.length" class="w-full border-collapse text-sm">
      <thead>
        <tr class="text-left border-b border-gray-200">
          <th class="py-2 pr-2">Name</th>
          <th class="py-2 pr-2">নাম (bn)</th>
          <th class="py-2 pr-2">Status</th>
          <th class="py-2 pr-2">Order</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="industry in industriesStore.list" :key="industry.id" class="border-b border-gray-100">
          <td class="py-2 pr-2">
            <RouterLink
              :to="`/industries/${industry.id}`"
              class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded"
            >
              {{ industry.name }}
            </RouterLink>
          </td>
          <td class="py-2 pr-2">{{ industry.name_bn }}</td>
          <td class="py-2 pr-2"><StatusBadge :status="industry.status" /></td>
          <td class="py-2 pr-2">{{ industry.sort_order }}</td>
        </tr>
      </tbody>
    </table>

    <p v-else-if="!industriesStore.loading.list">No industries found.</p>

    <Pagination v-if="industriesStore.meta" :meta="industriesStore.meta" @change="(page) => { filters.page = page; load() }" />
  </div>
</template>
