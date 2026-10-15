<script setup>
import { onMounted, reactive } from 'vue'
import { RouterLink } from 'vue-router'
import Pagination from '../../../components/ui/Pagination.vue'
import StatusBadge from '../../../components/ui/StatusBadge.vue'
import { useWeeklyChallengesStore } from '../stores/weeklyChallenges'

const weeklyChallengesStore = useWeeklyChallengesStore()

const filters = reactive({ status: '', page: 1 })

function load() {
  weeklyChallengesStore.fetchChallenges(filters)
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
      <h1 class="text-xl font-semibold">Weekly Challenges</h1>
      <RouterLink
        to="/weekly-challenges/new"
        class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        New Weekly Challenge
      </RouterLink>
    </div>

    <form class="flex flex-wrap gap-2 mb-4" @submit.prevent="applyFilters">
      <label class="sr-only" for="weekly-challenge-status-filter">Filter by status</label>
      <select
        id="weekly-challenge-status-filter"
        v-model="filters.status"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All statuses</option>
        <option value="draft">draft</option>
        <option value="active">active</option>
        <option value="archived">archived</option>
      </select>

      <button
        type="submit"
        :disabled="weeklyChallengesStore.loading.list"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ weeklyChallengesStore.loading.list ? 'Loading…' : 'Filter' }}
      </button>
    </form>

    <p v-if="weeklyChallengesStore.errors.list" class="text-red-600" role="alert">{{ weeklyChallengesStore.errors.list }}</p>

    <table v-else-if="!weeklyChallengesStore.loading.list && weeklyChallengesStore.list.length" class="w-full border-collapse text-sm">
      <thead>
        <tr class="text-left border-b border-gray-200">
          <th class="py-2 pr-2">Problem</th>
          <th class="py-2 pr-2">Title</th>
          <th class="py-2 pr-2">Week</th>
          <th class="py-2 pr-2">Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="challenge in weeklyChallengesStore.list" :key="challenge.id" class="border-b border-gray-100">
          <td class="py-2 pr-2">
            <RouterLink
              :to="`/weekly-challenges/${challenge.id}`"
              class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded"
            >
              {{ challenge.problem?.title || `#${challenge.problem?.id}` }}
            </RouterLink>
          </td>
          <td class="py-2 pr-2">{{ challenge.title }}</td>
          <td class="py-2 pr-2 text-xs text-gray-500">{{ challenge.week_start }} &ndash; {{ challenge.week_end }}</td>
          <td class="py-2 pr-2"><StatusBadge :status="challenge.status" /></td>
        </tr>
      </tbody>
    </table>

    <p v-else-if="!weeklyChallengesStore.loading.list">No weekly challenges found.</p>

    <Pagination v-if="weeklyChallengesStore.meta" :meta="weeklyChallengesStore.meta" @change="(page) => { filters.page = page; load() }" />
  </div>
</template>
