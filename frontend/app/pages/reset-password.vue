<script setup>
definePageMeta({ middleware: ['guest'] })

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const localePath = useLocalePath()
const authStore = useAuthStore()

// token/email come straight from the emailed link's query string and are
// passed directly to the API, never used for navigation — they don't need
// the same-origin redirect-safety treatment login.vue's safeRedirectTarget()
// applies to its own `redirect` query param.
const token = typeof route.query.token === 'string' ? route.query.token : ''
const email = typeof route.query.email === 'string' ? route.query.email : ''

const form = reactive({ password: '', password_confirmation: '' })

async function submit() {
  const result = await authStore.resetPassword({
    token,
    email,
    password: form.password,
    password_confirmation: form.password_confirmation,
  })

  // Laravel's Password::reset() doesn't start a session — redirect to
  // /login rather than logging in automatically, same as register.vue
  // doesn't invent its own success page.
  if (result.success) router.push(localePath({ path: '/login', query: { reset: 'success' } }))
}

useSeoMeta({ title: t('auth.reset_password_title') })
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
   <div v-reveal class="max-w-sm mx-auto">
    <h1 class="text-2xl font-semibold mb-6">{{ t('auth.reset_password_title') }}</h1>

    <p v-if="!token || !email" class="text-red-600 text-sm" role="alert">{{ t('auth.reset_password_missing_link_data') }}</p>

    <form v-else class="flex flex-col gap-3" @submit.prevent="submit">
      <label class="flex flex-col gap-1 text-sm font-semibold" for="reset-password-new">
        {{ t('auth.new_password_label') }}
        <input
          id="reset-password-new"
          v-model="form.password"
          type="password"
          required
          autocomplete="new-password"
          class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
        />
      </label>
      <p v-if="authStore.errors.password" class="text-red-600 text-sm" role="alert">{{ authStore.errors.password[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="reset-password-confirmation">
        {{ t('auth.password_confirmation_label') }}
        <input
          id="reset-password-confirmation"
          v-model="form.password_confirmation"
          type="password"
          required
          autocomplete="new-password"
          class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
        />
      </label>

      <p v-if="authStore.errors.token" class="text-red-600 text-sm" role="alert">{{ authStore.errors.token[0] }}</p>

      <button
        type="submit"
        :disabled="authStore.loading"
        class="rounded-md bg-secondary px-5 py-2 font-semibold text-white hover:bg-secondary/90 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
      >
        {{ authStore.loading ? t('auth.resetting_password') : t('auth.reset_password_button') }}
      </button>
    </form>
   </div>
  </div>
</template>
