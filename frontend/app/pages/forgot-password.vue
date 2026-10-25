<script setup>
definePageMeta({ middleware: ['guest'] })

const { t } = useI18n()
const authStore = useAuthStore()

const email = ref('')
const submitted = ref(false)

async function submit() {
  // Always show the same generic success state regardless of the actual
  // result — the frontend must not create an enumeration side-channel any
  // more than the backend does (see docs/API_DOCUMENTATION.md §2). Even a
  // network/validation failure here still shows the generic message rather
  // than a different one, except for a genuinely malformed email, which
  // authStore.errors.email surfaces the same way every other form does.
  const result = await authStore.forgotPassword(email.value)
  if (result.success || !result.errors?.email) submitted.value = true
}

useSeoMeta({ title: t('auth.forgot_password_title') })
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
   <div v-reveal class="max-w-sm mx-auto">
    <h1 class="text-2xl font-semibold mb-6">{{ t('auth.forgot_password_title') }}</h1>

    <p v-if="submitted" class="text-sm text-gray-700" role="status">
      {{ t('auth.forgot_password_generic_success') }}
    </p>

    <form v-else class="flex flex-col gap-3" @submit.prevent="submit">
      <p class="text-sm text-gray-600">{{ t('auth.forgot_password_instructions') }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="forgot-password-email">
        {{ t('auth.email_label') }}
        <input
          id="forgot-password-email"
          v-model="email"
          type="email"
          required
          autocomplete="email"
          class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
        />
      </label>
      <p v-if="authStore.errors.email" class="text-red-600 text-sm" role="alert">{{ authStore.errors.email[0] }}</p>

      <button
        type="submit"
        :disabled="authStore.loading"
        class="rounded-md bg-secondary px-5 py-2 font-semibold text-white hover:bg-secondary/90 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
      >
        {{ authStore.loading ? t('auth.sending_reset_link') : t('auth.send_reset_link_button') }}
      </button>
    </form>

    <p class="mt-4 text-sm text-gray-600">
      <NuxtLink :to="$localePath('/login')" class="text-secondary hover:underline">{{ t('auth.back_to_login') }}</NuxtLink>
    </p>
   </div>
  </div>
</template>
