<script setup>
import { onMounted, reactive } from 'vue'
import { RouterLink } from 'vue-router'
import Pagination from '../../../components/ui/Pagination.vue'
import StatusBadge from '../../../components/ui/StatusBadge.vue'
import { useFaqsStore } from '../stores/faqs'

const faqsStore = useFaqsStore()

const filters = reactive({ search: '', status: '', page: 1 })

function load() {
  faqsStore.fetchFaqs(filters)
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
      <h1 class="text-xl font-semibold">FAQs</h1>
      <RouterLink
        to="/cms/faqs/new"
        class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        New FAQ
      </RouterLink>
    </div>

    <form class="flex flex-wrap gap-2 mb-4" @submit.prevent="applyFilters">
      <label class="sr-only" for="faq-search">Search question</label>
      <input
        id="faq-search"
        v-model="filters.search"
        type="text"
        placeholder="Search question"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />

      <label class="sr-only" for="faq-status-filter">Filter by status</label>
      <select
        id="faq-status-filter"
        v-model="filters.status"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All statuses</option>
        <option value="active">active</option>
        <option value="inactive">inactive</option>
      </select>

      <button
        type="submit"
        :disabled="faqsStore.loading.list"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ faqsStore.loading.list ? 'Loading…' : 'Filter' }}
      </button>
    </form>

    <p v-if="faqsStore.errors.list" class="text-red-600" role="alert">{{ faqsStore.errors.list }}</p>

    <table v-else-if="!faqsStore.loading.list && faqsStore.list.length" class="w-full border-collapse text-sm">
      <thead>
        <tr class="text-left border-b border-gray-200">
          <th class="py-2 pr-2">Question</th>
          <th class="py-2 pr-2">Category</th>
          <th class="py-2 pr-2">Order</th>
          <th class="py-2 pr-2">Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="faq in faqsStore.list" :key="faq.id" class="border-b border-gray-100">
          <td class="py-2 pr-2">
            <RouterLink
              :to="`/cms/faqs/${faq.id}`"
              class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded"
            >
              {{ faq.question }}
            </RouterLink>
          </td>
          <td class="py-2 pr-2">{{ faq.category || '—' }}</td>
          <td class="py-2 pr-2">{{ faq.sort_order }}</td>
          <td class="py-2 pr-2"><StatusBadge :status="faq.status" /></td>
        </tr>
      </tbody>
    </table>

    <p v-else-if="!faqsStore.loading.list">No FAQs found.</p>

    <Pagination v-if="faqsStore.meta" :meta="faqsStore.meta" @change="(page) => { filters.page = page; load() }" />
  </div>
</template>
