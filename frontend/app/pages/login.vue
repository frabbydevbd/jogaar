<script setup>
import GoogleSignInButton from '~/modules/auth/components/GoogleSignInButton.vue'
import PhoneSignIn from '~/modules/auth/components/PhoneSignIn.vue'

definePageMeta({ middleware: ['guest'] })

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const localePath = useLocalePath()
const authStore = useAuthStore()

// Phone is the first choice when the server has SMS sign-in configured —
// most people in Bangladesh know their number better than an e-mail password.
const siteSettings = useSiteSettingsStore()
const phoneEnabled = computed(() => siteSettings.phoneLoginEnabled)
const method = ref('phone')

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

    <!-- Phone / e-mail switch — only when phone sign-in is configured on
         the server (siteSettings.phoneLoginEnabled); otherwise the page is
         exactly the e-mail form it always was. -->
    <div v-if="phoneEnabled" class="mb-5 grid grid-cols-2 rounded-full bg-[#F1F1F6] p-1 text-sm font-semibold" role="tablist">
      <button
        type="button"
        role="tab"
        :aria-selected="method === 'phone'"
        class="rounded-full py-2 transition"
        :class="method === 'phone' ? 'bg-white text-secondary shadow-sm' : 'text-gray-500 hover:text-secondary'"
        @click="method = 'phone'"
      >
        {{ t('auth.phone.tab_phone') }}
      </button>
      <button
        type="button"
        role="tab"
        :aria-selected="method === 'email'"
        class="rounded-full py-2 transition"
        :class="method === 'email' ? 'bg-white text-secondary shadow-sm' : 'text-gray-500 hover:text-secondary'"
        @click="method = 'email'"
      >
        {{ t('auth.phone.tab_email') }}
      </button>
    </div>

    <PhoneSignIn v-if="phoneEnabled && method === 'phone'" context="signin" @success="router.push(safeRedirectTarget())" />

    <form v-else class="flex flex-col gap-3" @submit.prevent="submit">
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
