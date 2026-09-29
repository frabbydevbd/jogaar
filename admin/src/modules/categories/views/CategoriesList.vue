<script setup>
import { onMounted, reactive } from 'vue'
import { RouterLink } from 'vue-router'
import Pagination from '../../../components/ui/Pagination.vue'
import StatusBadge from '../../../components/ui/StatusBadge.vue'
import { useCategoriesStore } from '../stores/categories'

const categoriesStore = useCategoriesStore()

const filters = reactive({ search: '', status: '', parent_id: '', page: 1 })

function load() {
  categoriesStore.fetchCategories(filters)
}

function applyFilters() {
  filters.page = 1
  load()
}

onMounted(() => {
  categoriesStore.fetchRootCategories()
  load()
})
</script>

<template>
  <div>
    <div class="flex items-center justify-between mb-4">
      <h1 class="text-xl font-semibold">Categories</h1>
      <RouterLink
        to="/categories/new"
        class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        New Category
      </RouterLink>
    </div>

    <form class="flex flex-wrap gap-2 mb-4" @submit.prevent="applyFilters">
      <label class="sr-only" for="category-search">Search name</label>
      <input
        id="category-search"
        v-model="filters.search"
        type="text"
        placeholder="Search name"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />

      <label class="sr-only" for="category-status-filter">Filter by status</label>
      <select
        id="category-status-filter"
        v-model="filters.status"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All statuses</option>
        <option value="active">active</option>
        <option value="inactive">inactive</option>
      </select>

      <label class="sr-only" for="category-parent-filter">Filter by parent</label>
      <select
        id="category-parent-filter"
        v-model="filters.parent_id"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All categories</option>
        <option v-for="root in categoriesStore.roots" :key="root.id" :value="root.id">Under: {{ root.name }}</option>
      </select>

      <button
        type="submit"
        :disabled="categoriesStore.loading.list"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ categoriesStore.loading.list ? 'Loading…' : 'Filter' }}
      </button>
    </form>

    <p v-if="categoriesStore.errors.list" class="text-red-600" role="alert">{{ categoriesStore.errors.list }}</p>

    <table v-else-if="!categoriesStore.loading.list && categoriesStore.list.length" class="w-full border-collapse text-sm">
      <thead>
        <tr class="text-left border-b border-gray-200">
          <th class="py-2 pr-2">Name</th>
          <th class="py-2 pr-2">নাম (bn)</th>
          <th class="py-2 pr-2">Parent</th>
          <th class="py-2 pr-2">Status</th>
          <th class="py-2 pr-2">Order</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="category in categoriesStore.list" :key="category.id" class="border-b border-gray-100">
          <td class="py-2 pr-2">
            <RouterLink
              :to="`/categories/${category.id}`"
              class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded"
            >
              {{ category.name }}
            </RouterLink>
          </td>
          <td class="py-2 pr-2">{{ category.name_bn }}</td>
          <td class="py-2 pr-2">{{ category.parent?.name || '—' }}</td>
          <td class="py-2 pr-2"><StatusBadge :status="category.status" /></td>
          <td class="py-2 pr-2">{{ category.sort_order }}</td>
        </tr>
      </tbody>
    </table>

    <p v-else-if="!categoriesStore.loading.list">No categories found.</p>

    <Pagination v-if="categoriesStore.meta" :meta="categoriesStore.meta" @change="(page) => { filters.page = page; load() }" />
  </div>
</template>
