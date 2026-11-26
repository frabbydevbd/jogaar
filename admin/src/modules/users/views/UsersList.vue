<script setup>
import { onMounted, reactive } from 'vue'
import { RouterLink } from 'vue-router'
import Pagination from '../../../components/ui/Pagination.vue'
import StatusBadge from '../../../components/ui/StatusBadge.vue'
import { useUsersStore } from '../stores/users'

const usersStore = useUsersStore()

const filters = reactive({
  search: '',
  role: '',
  status: '',
  page: 1,
})

function load() {
  usersStore.fetchUsers(filters)
}

function applyFilters() {
  filters.page = 1
  load()
}

onMounted(load)
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold mb-4">Users</h1>

    <form class="flex flex-wrap gap-2 mb-4" @submit.prevent="applyFilters">
      <label class="sr-only" for="user-search">Search name or email</label>
      <input
        id="user-search"
        v-model="filters.search"
        type="text"
        placeholder="Search name or email"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />

      <label class="sr-only" for="user-role-filter">Filter by role</label>
      <select
        id="user-role-filter"
        v-model="filters.role"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All roles</option>
        <option value="user">user</option>
        <option value="admin">admin</option>
        <option value="super_admin">super_admin</option>
      </select>

      <label class="sr-only" for="user-status-filter">Filter by status</label>
      <select
        id="user-status-filter"
        v-model="filters.status"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      >
        <option value="">All statuses</option>
        <option value="active">active</option>
        <option value="inactive">inactive</option>
      </select>

      <button
        type="submit"
        :disabled="usersStore.loading.list"
        class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ usersStore.loading.list ? 'Loading…' : 'Filter' }}
      </button>
    </form>

    <p v-if="usersStore.errors.list" class="text-red-600" role="alert">{{ usersStore.errors.list }}</p>

    <table v-else-if="!usersStore.loading.list && usersStore.list.length" class="w-full border-collapse text-sm">
      <thead>
        <tr class="text-left border-b border-gray-200">
          <th class="py-2 pr-2"></th>
          <th class="py-2 pr-2">Name</th>
          <th class="py-2 pr-2">Email</th>
          <th class="py-2 pr-2">Phone</th>
          <th class="py-2 pr-2">Role</th>
          <th class="py-2 pr-2">Status</th>
          <th class="py-2 pr-2">Joined</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="user in usersStore.list" :key="user.id" class="border-b border-gray-100">
          <td class="py-2 pr-2">
            <img v-if="user.avatar_url" :src="user.avatar_url" alt="" class="h-8 w-8 rounded-full object-cover" />
            <div v-else class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-200 text-xs font-semibold text-gray-600">
              {{ user.name.charAt(0).toUpperCase() }}
            </div>
          </td>
          <td class="py-2 pr-2">
            <RouterLink :to="`/users/${user.id}`" class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded">
              {{ user.name }}
            </RouterLink>
          </td>
          <td class="py-2 pr-2">{{ user.email || user.phone || '—' }}</td>
          <td class="py-2 pr-2">{{ user.phone || '—' }}</td>
          <td class="py-2 pr-2">{{ user.role }}</td>
          <td class="py-2 pr-2"><StatusBadge :status="user.status" /></td>
          <td class="py-2 pr-2">{{ new Date(user.created_at).toLocaleDateString() }}</td>
        </tr>
      </tbody>
    </table>

    <p v-else-if="!usersStore.loading.list">No users found.</p>

    <Pagination v-if="usersStore.meta" :meta="usersStore.meta" @change="(page) => { filters.page = page; load() }" />
  </div>
</template>
