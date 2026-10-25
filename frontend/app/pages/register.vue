<script setup>
import GoogleSignInButton from '~/modules/auth/components/GoogleSignInButton.vue'

definePageMeta({ middleware: ['guest'] })

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const localePath = useLocalePath()
const authStore = useAuthStore()

const form = reactive({ name: '', email: '', password: '', password_confirmation: '' })

function safeRedirectTarget() {
  const target = route.query.redirect

  if (typeof target !== 'string' || !target.startsWith('/') || target.startsWith('//')) {
    return localePath('/')
  }

  return target
}

async function submit() {
  const result = await authStore.register({ ...form })
  if (result.success) router.push(safeRedirectTarget())
}

useSeoMeta({ title: t('auth.register_title') })
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
   <div v-reveal class="max-w-sm mx-auto">
    <h1 class="text-2xl font-semibold mb-6">{{ t('auth.register_title') }}</h1>

    <form class="flex flex-col gap-3" @submit.prevent="submit">
      <label class="flex flex-col gap-1 text-sm font-semibold" for="register-name">
        {{ t('auth.name_label') }}
        <input
          id="register-name"
          v-model="form.name"
          type="text"
          required
          autocomplete="name"
          class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
        />
      </label>
      <p v-if="authStore.errors.name" class="text-red-600 text-sm" role="alert">{{ authStore.errors.name[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="register-email">
        {{ t('auth.email_label') }}
        <input
          id="register-email"
          v-model="form.email"
          type="email"
          required
          autocomplete="email"
          class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
        />
      </label>
      <p v-if="authStore.errors.email" class="text-red-600 text-sm" role="alert">{{ authStore.errors.email[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="register-password">
        {{ t('auth.password_label') }}
        <input
          id="register-password"
          v-model="form.password"
          type="password"
          required
          autocomplete="new-password"
          class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
        />
      </label>
      <p v-if="authStore.errors.password" class="text-red-600 text-sm" role="alert">{{ authStore.errors.password[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="register-password-confirmation">
        {{ t('auth.password_confirmation_label') }}
        <input
          id="register-password-confirmation"
          v-model="form.password_confirmation"
          type="password"
          required
          autocomplete="new-password"
          class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
        />
      </label>

      <button
        type="submit"
        :disabled="authStore.loading"
        class="rounded-md bg-secondary px-5 py-2 font-semibold text-white hover:bg-secondary/90 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
      >
        {{ authStore.loading ? t('auth.registering') : t('auth.register_button') }}
      </button>
    </form>

    <GoogleSignInButton class="mt-5" context="signup" @success="router.push(safeRedirectTarget())" />

    <p class="mt-4 text-sm text-gray-600">
      {{ t('auth.already_have_account') }}
      <NuxtLink :to="$localePath(`/login?redirect=${encodeURIComponent(safeRedirectTarget())}`)" class="text-secondary hover:underline">
        {{ t('auth.login_link') }}
      </NuxtLink>
    </p>
   </div>
  </div>
</template>
