<script setup>
import { onMounted, reactive } from 'vue'
import { RouterLink } from 'vue-router'
import Pagination from '../../../components/ui/Pagination.vue'
import { useCommonStore } from '../../../stores/common'
import { useProblemsStore } from '../stores/problems'

const problemsStore = useProblemsStore()
const commonStore = useCommonStore()

const filters = reactive({ search: '', status: '', category_id: '', industry_id: '', page: 1 })

function load() {
  problemsStore.fetchProblems(filters)
}

function applyFilters() {
  filters.page = 1
  load()
}

onMounted(() => {
  commonStore.fetchCategories()
  commonStore.fetchIndustries()
  load()
})
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold mb-4">Problems</h1>

    <form class="flex flex-wrap gap-2 mb-4" @submit.prevent="applyFilters">
      <label class="sr-only" for="problem-search">Search title/description</label>
      <input
        id="problem-search"
        v-model="filters.search"
        type="text"
        placeholder="Search title/description"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />

      <label class="sr-only" for="problem-status-filter">Filter by status</label>
      <select
        id="problem-status-filter"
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

      <label class="sr-only" for="problem-category-filter">Filter by category</label>
      <select
        id="problem-category-filter"
        v-model="filters.category_id"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All categories</option>
        <option v-for="category in commonStore.categories" :key="category.id" :value="category.id">{{ category.name }}</option>
      </select>

      <label class="sr-only" for="problem-industry-filter">Filter by industry</label>
      <select
        id="problem-industry-filter"
        v-model="filters.industry_id"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All industries</option>
        <option v-for="industry in commonStore.industries" :key="industry.id" :value="industry.id">{{ industry.name }}</option>
      </select>

      <button
        type="submit"
        :disabled="problemsStore.loading.list"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ problemsStore.loading.list ? 'Loading…' : 'Filter' }}
      </button>
    </form>

    <p v-if="problemsStore.errors.list" class="text-red-600" role="alert">{{ problemsStore.errors.list }}</p>

    <table v-else-if="!problemsStore.loading.list && problemsStore.list.length" class="w-full border-collapse text-sm">
      <thead>
        <tr class="text-left border-b border-gray-200">
          <th class="py-2 pr-2">Title</th>
          <th class="py-2 pr-2">Submitter</th>
          <th class="py-2 pr-2">Status</th>
          <th class="py-2 pr-2">Category</th>
          <th class="py-2 pr-2">Submitted</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="problem in problemsStore.list" :key="problem.id" class="border-b border-gray-100">
          <td class="py-2 pr-2">
            <RouterLink
              :to="`/problems/${problem.id}`"
              class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded"
            >
              {{ problem.title || `(untitled — ${problem.status})` }}
            </RouterLink>
          </td>
          <td class="py-2 pr-2">{{ problem.user?.name || '—' }}</td>
          <td class="py-2 pr-2">{{ problem.status }}</td>
          <td class="py-2 pr-2">
            {{ problem.category?.name || '—' }}
            <span
              v-if="problem.suggested_category || problem.suggested_location"
              class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800"
              title="Submitter typed their own category/location — review it on the detail page"
            >suggestion</span>
          </td>
          <td class="py-2 pr-2">{{ new Date(problem.created_at).toLocaleDateString() }}</td>
        </tr>
      </tbody>
    </table>

    <p v-else-if="!problemsStore.loading.list">No problems found.</p>

    <Pagination v-if="problemsStore.meta" :meta="problemsStore.meta" @change="(page) => { filters.page = page; load() }" />
  </div>
</template>
