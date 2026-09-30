<script setup>
import { onMounted, reactive } from 'vue'
import { RouterLink } from 'vue-router'
import Pagination from '../../../components/ui/Pagination.vue'
import { useCmsPagesStore } from '../stores/cmsPages'

const cmsPagesStore = useCmsPagesStore()

const filters = reactive({ search: '', status: '', page: 1 })

function load() {
  cmsPagesStore.fetchPages(filters)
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
      <h1 class="text-xl font-semibold">CMS Pages</h1>
      <RouterLink
        to="/cms/pages/new"
        class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        New Page
      </RouterLink>
    </div>

    <form class="flex flex-wrap gap-2 mb-4" @submit.prevent="applyFilters">
      <label class="sr-only" for="page-search">Search title</label>
      <input
        id="page-search"
        v-model="filters.search"
        type="text"
        placeholder="Search title"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />

      <label class="sr-only" for="page-status-filter">Filter by status</label>
      <select
        id="page-status-filter"
        v-model="filters.status"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All statuses</option>
        <option value="draft">draft</option>
        <option value="published">published</option>
      </select>

      <button
        type="submit"
        :disabled="cmsPagesStore.loading.list"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ cmsPagesStore.loading.list ? 'Loading…' : 'Filter' }}
      </button>
    </form>

    <p v-if="cmsPagesStore.errors.list" class="text-red-600" role="alert">{{ cmsPagesStore.errors.list }}</p>

    <table v-else-if="!cmsPagesStore.loading.list && cmsPagesStore.list.length" class="w-full border-collapse text-sm">
      <thead>
        <tr class="text-left border-b border-gray-200">
          <th class="py-2 pr-2">Title</th>
          <th class="py-2 pr-2">Slug</th>
          <th class="py-2 pr-2">Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="page in cmsPagesStore.list" :key="page.id" class="border-b border-gray-100">
          <td class="py-2 pr-2">
            <RouterLink
              :to="`/cms/pages/${page.id}`"
              class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded"
            >
              {{ page.title }}
            </RouterLink>
          </td>
          <td class="py-2 pr-2">{{ page.slug }}</td>
          <td class="py-2 pr-2">{{ page.status }}</td>
        </tr>
      </tbody>
    </table>

    <p v-else-if="!cmsPagesStore.loading.list">No pages found.</p>

    <Pagination v-if="cmsPagesStore.meta" :meta="cmsPagesStore.meta" @change="(page) => { filters.page = page; load() }" />
  </div>
</template>
