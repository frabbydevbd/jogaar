<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const form = ref({ email: '', password: '' })
const notAuthorizedMessage = ref('')

/**
 * Only a same-origin relative path is a valid redirect target — mirrors
 * frontend/app/pages/login.vue's safeRedirectTarget() exactly (reject
 * absolute/protocol-relative "//host" URLs, or a non-string value).
 */
function safeRedirectTarget() {
  const target = route.query.redirect

  if (typeof target !== 'string' || !target.startsWith('/') || target.startsWith('//')) {
    return '/'
  }

  return target
}

async function submit() {
  notAuthorizedMessage.value = ''

  const result = await authStore.login({ email: form.value.email, password: form.value.password })
  if (!result.success) return

  if (!authStore.isAdmin) {
    // A real user account, correctly authenticated, just not one with
    // admin/super_admin access — log the session back out immediately
    // rather than leaving an authenticated-but-unauthorized session
    // sitting in the admin app. The backend's own /admin/* role check is
    // still the real boundary; this only keeps the SPA's own state honest.
    await authStore.logout()
    notAuthorizedMessage.value = 'This account does not have access to the admin panel.'
    return
  }

  router.push(safeRedirectTarget())
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center px-4">
    <div class="w-full max-w-sm">
      <h1 class="text-xl font-semibold mb-6 text-center">Jogaar Admin</h1>

      <form class="flex flex-col gap-3" @submit.prevent="submit">
        <label class="flex flex-col gap-1 text-sm font-semibold" for="login-email">
          Email
          <input
            id="login-email"
            v-model="form.email"
            type="email"
            required
            autocomplete="email"
            class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"
          />
        </label>
        <p v-if="authStore.errors.email" class="text-red-600 text-sm" role="alert">{{ authStore.errors.email[0] }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="login-password">
          Password
          <input
            id="login-password"
            v-model="form.password"
            type="password"
            required
            autocomplete="current-password"
            class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"
          />
        </label>
        <p v-if="authStore.errors.password" class="text-red-600 text-sm" role="alert">{{ authStore.errors.password[0] }}</p>

        <p v-if="notAuthorizedMessage" class="text-red-600 text-sm" role="alert">{{ notAuthorizedMessage }}</p>

        <button
          type="submit"
          :disabled="authStore.loading"
          class="rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
        >
          {{ authStore.loading ? 'Logging in…' : 'Log In' }}
        </button>
      </form>
    </div>
  </div>
</template>
