<script setup>
import GoogleSignInButton from '~/modules/auth/components/GoogleSignInButton.vue'

definePageMeta({ middleware: ['guest'] })

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const localePath = useLocalePath()
const authStore = useAuthStore()

const form = reactive({ email: '', password: '' })

/**
 * Only a same-origin relative path is a valid redirect target — reject
 * anything that could send a user off-site (absolute URLs, protocol-
 * relative "//host" URLs, or a non-string value).
 */
function safeRedirectTarget() {
  const target = route.query.redirect

  if (typeof target !== 'string' || !target.startsWith('/') || target.startsWith('//')) {
    return localePath('/')
  }

  return target
}

async function submit() {
  const result = await authStore.login({ email: form.email, password: form.password })
  if (result.success) router.push(safeRedirectTarget())
}

useSeoMeta({ title: t('auth.login_title') })
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
   <div v-reveal class="max-w-sm mx-auto">
    <h1 class="text-2xl font-semibold mb-6">{{ t('auth.login_title') }}</h1>

    <p v-if="route.query.reset === 'success'" class="mb-4 text-sm text-secondary" role="status">
      {{ t('auth.password_reset_success') }}
    </p>

    <form class="flex flex-col gap-3" @submit.prevent="submit">
      <label class="flex flex-col gap-1 text-sm font-semibold" for="login-email">
        {{ t('auth.email_label') }}
        <input
          id="login-email"
          v-model="form.email"
          type="email"
          required
          autocomplete="email"
          class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
        />
      </label>
      <p v-if="authStore.errors.email" class="text-red-600 text-sm" role="alert">{{ authStore.errors.email[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="login-password">
        {{ t('auth.password_label') }}
        <input
          id="login-password"
          v-model="form.password"
          type="password"
          required
          autocomplete="current-password"
          class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
        />
      </label>
      <p v-if="authStore.errors.password" class="text-red-600 text-sm" role="alert">{{ authStore.errors.password[0] }}</p>

      <NuxtLink :to="$localePath('/forgot-password')" class="text-sm text-secondary hover:underline self-start">
        {{ t('auth.forgot_password_link') }}
      </NuxtLink>

      <button
        type="submit"
        :disabled="authStore.loading"
        class="rounded-md bg-secondary px-5 py-2 font-semibold text-white hover:bg-secondary/90 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
      >
        {{ authStore.loading ? t('auth.logging_in') : t('auth.login_button') }}
      </button>
    </form>

    <GoogleSignInButton class="mt-5" context="signin" @success="router.push(safeRedirectTarget())" />

    <p class="mt-4 text-sm text-gray-600">
      {{ t('auth.no_account_yet') }}
      <NuxtLink :to="$localePath(`/register?redirect=${encodeURIComponent(safeRedirectTarget())}`)" class="text-secondary hover:underline">
        {{ t('auth.register_link') }}
      </NuxtLink>
    </p>
   </div>
  </div>
</template>
