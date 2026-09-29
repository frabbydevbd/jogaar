<script setup>
import { onMounted, reactive } from 'vue'
import { RouterLink } from 'vue-router'
import Pagination from '../../../components/ui/Pagination.vue'
import StatusBadge from '../../../components/ui/StatusBadge.vue'
import { useLocationsStore } from '../stores/locations'

const locationsStore = useLocationsStore()

const filters = reactive({ search: '', status: '', type: '', page: 1 })

function load() {
  locationsStore.fetchLocations(filters)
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
      <h1 class="text-xl font-semibold">Locations</h1>
      <RouterLink
        to="/locations/new"
        class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        New Location
      </RouterLink>
    </div>

    <form class="flex flex-wrap gap-2 mb-4" @submit.prevent="applyFilters">
      <label class="sr-only" for="location-search">Search name</label>
      <input
        id="location-search"
        v-model="filters.search"
        type="text"
        placeholder="Search name"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />

      <label class="sr-only" for="location-type-filter">Filter by type</label>
      <select
        id="location-type-filter"
        v-model="filters.type"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All types</option>
        <option value="division">division</option>
        <option value="district">district</option>
        <option value="upazila">upazila</option>
      </select>

      <label class="sr-only" for="location-status-filter">Filter by status</label>
      <select
        id="location-status-filter"
        v-model="filters.status"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All statuses</option>
        <option value="active">active</option>
        <option value="inactive">inactive</option>
      </select>

      <button
        type="submit"
        :disabled="locationsStore.loading.list"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ locationsStore.loading.list ? 'Loading…' : 'Filter' }}
      </button>
    </form>

    <p v-if="locationsStore.errors.list" class="text-red-600" role="alert">{{ locationsStore.errors.list }}</p>

    <table v-else-if="!locationsStore.loading.list && locationsStore.list.length" class="w-full border-collapse text-sm">
      <thead>
        <tr class="text-left border-b border-gray-200">
          <th class="py-2 pr-2">Name</th>
          <th class="py-2 pr-2">নাম (bn)</th>
          <th class="py-2 pr-2">Type</th>
          <th class="py-2 pr-2">Parent</th>
          <th class="py-2 pr-2">Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="location in locationsStore.list" :key="location.id" class="border-b border-gray-100">
          <td class="py-2 pr-2">
            <RouterLink
              :to="`/locations/${location.id}`"
              class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded"
            >
              {{ location.name }}
            </RouterLink>
          </td>
          <td class="py-2 pr-2">{{ location.name_bn }}</td>
          <td class="py-2 pr-2">{{ location.type }}</td>
          <td class="py-2 pr-2">{{ location.parent?.name || '—' }}</td>
          <td class="py-2 pr-2"><StatusBadge :status="location.status" /></td>
        </tr>
      </tbody>
    </table>

    <p v-else-if="!locationsStore.loading.list">No locations found.</p>

    <Pagination v-if="locationsStore.meta" :meta="locationsStore.meta" @change="(page) => { filters.page = page; load() }" />
  </div>
</template>
