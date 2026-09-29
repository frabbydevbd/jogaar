<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppNav from './components/common/AppNav.vue'

// "Who is logged in" is now resolved by the router's own beforeEach guard
// (router/index.js) before any route ever renders — not here. Doing it
// twice (here in onMounted, and in the guard) raced against each other:
// App.vue's onMounted and the router's first navigation are not reliably
// ordered, so the guard couldn't depend on this having already run. See
// the Phase 5.10 final report §C.
const route = useRoute()
const isLoginRoute = computed(() => route.name === 'login')
</script>

<template>
  <div id="admin-app" class="min-h-screen bg-white text-gray-900">
    <header v-if="!isLoginRoute" class="flex items-center gap-6 px-6 py-4 border-b border-gray-200">
      <strong>Jogaar Admin</strong>
      <AppNav />
    </header>
    <main :class="isLoginRoute ? '' : 'max-w-4xl mx-auto p-6'">
      <RouterView />
    </main>
  </div>
</template>
