<script setup>
import { computed, onMounted, ref } from 'vue'
import StatusBadge from '../../../components/ui/StatusBadge.vue'
import { useAuthStore } from '../../auth/stores/auth'
import { useUsersStore } from '../stores/users'

const props = defineProps({
  id: { type: [String, Number], required: true },
})

const authStore = useAuthStore()
const usersStore = useUsersStore()

const selectedRole = ref('')
// Transient, action-triggered feedback (not persisted list/detail state) —
// read straight from the store action's own return value, same as any
// other `const result = await store.action()` call.
const statusMessage = ref('')
const roleMessage = ref('')

const roleOptions = computed(() => {
  const options = ['user', 'admin']
  if (authStore.user?.role === 'super_admin' || usersStore.current?.role === 'super_admin') {
    options.push('super_admin')
  }
  return options
})

async function load() {
  if (!authStore.loaded) await authStore.fetchUser()
  const result = await usersStore.fetchUser(props.id)
  if (result.success) selectedRole.value = result.data.role
}

async function toggleStatus() {
  statusMessage.value = ''
  const nextStatus = usersStore.current.status === 'active' ? 'inactive' : 'active'
  const result = await usersStore.updateStatus(props.id, nextStatus)

  if (!result.success && !result.cancelled) {
    statusMessage.value = result.errors?.status?.[0] || result.message
  }
}

async function saveRole() {
  roleMessage.value = ''
  const result = await usersStore.updateRole(props.id, selectedRole.value)

  if (result.success) {
    selectedRole.value = result.data.role
  } else {
    roleMessage.value = result.errors?.role?.[0] || result.message
    selectedRole.value = usersStore.current.role
  }
}

onMounted(load)
</script>

<template>
  <div>
    <p class="mb-4">
      <RouterLink to="/users" class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded">
        &larr; Back to users
      </RouterLink>
    </p>

    <p v-if="usersStore.loading.detail">Loading…</p>
    <p v-else-if="usersStore.errors.detail" class="text-red-600" role="alert">{{ usersStore.errors.detail }}</p>

    <div v-else-if="usersStore.current">
      <div class="flex items-center gap-3">
        <img v-if="usersStore.current.avatar_url" :src="usersStore.current.avatar_url" alt="" class="h-12 w-12 rounded-full object-cover" />
        <div v-else class="flex h-12 w-12 items-center justify-center rounded-full bg-gray-200 text-lg font-semibold text-gray-600">
          {{ usersStore.current.name.charAt(0).toUpperCase() }}
        </div>
        <h1 class="text-xl font-semibold">{{ usersStore.current.name }}</h1>
      </div>
      <dl class="grid grid-cols-[max-content_1fr] gap-x-4 gap-y-1 mt-3 mb-6 text-sm">
        <dt class="font-semibold">Email</dt>
        <dd>{{ usersStore.current.email || '— (phone sign-in only)' }}</dd>
        <dt class="font-semibold">Phone</dt>
        <dd>{{ usersStore.current.phone || '—' }}</dd>
        <dt class="font-semibold">Status</dt>
        <dd><StatusBadge :status="usersStore.current.status" /></dd>
        <dt class="font-semibold">Joined</dt>
        <dd>{{ new Date(usersStore.current.created_at).toLocaleString() }}</dd>
        <dt class="font-semibold">Last updated</dt>
        <dd>{{ new Date(usersStore.current.updated_at).toLocaleString() }}</dd>
      </dl>

      <section class="pt-4 border-t border-gray-200">
        <h2 class="font-semibold mb-2">Status</h2>
        <button
          type="button"
          :disabled="usersStore.loading.status"
          class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
          @click="toggleStatus"
        >
          {{ usersStore.loading.status ? 'Saving…' : usersStore.current.status === 'active' ? 'Deactivate' : 'Activate' }}
        </button>
        <p v-if="statusMessage" class="text-red-600 mt-2" role="alert">{{ statusMessage }}</p>
      </section>

      <section class="pt-4 mt-4 border-t border-gray-200">
        <h2 class="font-semibold mb-2">Role</h2>
        <label class="sr-only" for="user-role">Role</label>
        <select
          id="user-role"
          v-model="selectedRole"
          :disabled="usersStore.loading.role"
          class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
        >
          <option v-for="role in roleOptions" :key="role" :value="role">{{ role }}</option>
        </select>
        <button
          type="button"
          :disabled="usersStore.loading.role || selectedRole === usersStore.current.role"
          class="ml-2 rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
          @click="saveRole"
        >
          {{ usersStore.loading.role ? 'Saving…' : 'Save role' }}
        </button>
        <p v-if="roleMessage" class="text-red-600 mt-2" role="alert">{{ roleMessage }}</p>
      </section>
    </div>
  </div>
</template>
