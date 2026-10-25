<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '../../modules/auth/stores/auth'

// Static list — grows as modules are added; still a plain array, not a
// generic nav-registry system (avoid over-engineering).
const links = [
  { to: '/', label: 'Dashboard' },
  { to: '/problems', label: 'Problems' },
  { to: '/problem-reports', label: 'Reports' },
  { to: '/solutions', label: 'Solutions' },
  { to: '/users', label: 'Users' },
  { to: '/categories', label: 'Categories' },
  { to: '/industries', label: 'Industries' },
  { to: '/locations', label: 'Locations' },
  { to: '/cms/pages', label: 'Pages' },
  { to: '/cms/faqs', label: 'FAQs' },
  { to: '/analytics', label: 'Analytics' },
  { to: '/problem-challenges', label: 'Can You Solve This?' },
  { to: '/weekly-challenges', label: 'Weekly Challenges' },
  { to: '/site-settings', label: 'Site Settings' },
]

const router = useRouter()
const authStore = useAuthStore()

async function logout() {
  await authStore.logout()
  router.push('/login')
}
</script>

<template>
  <nav class="flex items-center gap-4">
    <RouterLink
      v-for="link in links"
      :key="link.to"
      :to="link.to"
      class="text-sm font-medium text-gray-600 hover:text-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded"
      active-class="text-emerald-700"
    >
      {{ link.label }}
    </RouterLink>

    <button
      v-if="authStore.isAuthenticated"
      type="button"
      class="text-sm font-medium text-gray-600 hover:text-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded"
      @click="logout"
    >
      Logout
    </button>
  </nav>
</template>
