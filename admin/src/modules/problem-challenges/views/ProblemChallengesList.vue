<script setup>
import { onMounted, reactive } from 'vue'
import { RouterLink } from 'vue-router'
import Pagination from '../../../components/ui/Pagination.vue'
import StatusBadge from '../../../components/ui/StatusBadge.vue'
import { useProblemChallengesStore } from '../stores/problemChallenges'

const problemChallengesStore = useProblemChallengesStore()

const filters = reactive({ status: '', page: 1 })

function load() {
  problemChallengesStore.fetchChallenges(filters)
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
      <h1 class="text-xl font-semibold">Can You Solve This? — Challenges</h1>
      <RouterLink
        to="/problem-challenges/new"
        class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        New Challenge
      </RouterLink>
    </div>

    <form class="flex flex-wrap gap-2 mb-4" @submit.prevent="applyFilters">
      <label class="sr-only" for="challenge-status-filter">Filter by status</label>
      <select
        id="challenge-status-filter"
        v-model="filters.status"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All statuses</option>
        <option value="active">active</option>
        <option value="inactive">inactive</option>
      </select>

      <button
        type="submit"
        :disabled="problemChallengesStore.loading.list"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ problemChallengesStore.loading.list ? 'Loading…' : 'Filter' }}
      </button>
    </form>

    <p v-if="problemChallengesStore.errors.list" class="text-red-600" role="alert">{{ problemChallengesStore.errors.list }}</p>

    <table v-else-if="!problemChallengesStore.loading.list && problemChallengesStore.list.length" class="w-full border-collapse text-sm">
      <thead>
        <tr class="text-left border-b border-gray-200">
          <th class="py-2 pr-2">Problem</th>
          <th class="py-2 pr-2">Custom title</th>
          <th class="py-2 pr-2">Schedule</th>
          <th class="py-2 pr-2">Order</th>
          <th class="py-2 pr-2">Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="challenge in problemChallengesStore.list" :key="challenge.id" class="border-b border-gray-100">
          <td class="py-2 pr-2">
            <RouterLink
              :to="`/problem-challenges/${challenge.id}`"
              class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded"
            >
              {{ challenge.problem?.title || `#${challenge.problem?.id}` }}
            </RouterLink>
            <span v-if="challenge.problem?.status !== 'published'" class="ml-1 text-xs text-amber-600">(no longer published)</span>
          </td>
          <td class="py-2 pr-2">{{ challenge.title || '—' }}</td>
          <td class="py-2 pr-2 text-xs text-gray-500">
            <template v-if="challenge.starts_at || challenge.ends_at">
              {{ challenge.starts_at ? new Date(challenge.starts_at).toLocaleDateString() : 'anytime' }}
              &ndash;
              {{ challenge.ends_at ? new Date(challenge.ends_at).toLocaleDateString() : 'no end' }}
            </template>
            <template v-else>always</template>
          </td>
          <td class="py-2 pr-2">{{ challenge.sort_order }}</td>
          <td class="py-2 pr-2"><StatusBadge :status="challenge.status" /></td>
        </tr>
      </tbody>
    </table>

    <p v-else-if="!problemChallengesStore.loading.list">No challenges found.</p>

    <Pagination v-if="problemChallengesStore.meta" :meta="problemChallengesStore.meta" @change="(page) => { filters.page = page; load() }" />
  </div>
</template>
