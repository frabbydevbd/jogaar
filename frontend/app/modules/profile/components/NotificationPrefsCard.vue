<script setup>
/**
 * Notification e-mail opt-out (PUT /user/notification-preferences). The
 * same switch the "unsubscribe" link in every notification e-mail flips.
 * In-app notifications are not affected.
 */
const { t } = useI18n()
const authStore = useAuthStore()

const saving = ref(false)
const saved = ref(false)
const error = ref('')

const enabled = computed(() => authStore.user?.email_notifications !== false)

async function toggle() {
  saving.value = true
  saved.value = false
  error.value = ''

  const { request } = useApi()
  const result = await request({
    url: '/user/notification-preferences',
    method: 'PUT',
    data: { email_notifications: !enabled.value },
  })

  saving.value = false
  if (result.success) {
    authStore.user = result.data
    saved.value = true
  } else {
    error.value = result.message
  }
}
</script>

<template>
  <div class="rounded-2xl border border-[#E7E6F0] bg-white p-6">
    <h2 class="mb-1 text-lg font-bold text-secondary">{{ t('profile.notifications_title') }}</h2>
    <p class="mb-4 text-sm text-[#6B697A]">{{ t('profile.notifications_hint') }}</p>

    <div class="flex items-center justify-between gap-4">
      <span id="email-notifications-label" class="text-sm font-semibold text-secondary">{{ t('profile.email_notifications_label') }}</span>
      <button
        type="button"
        role="switch"
        :aria-checked="enabled"
        aria-labelledby="email-notifications-label"
        :disabled="saving || !authStore.user?.email"
        class="relative h-7 w-12 shrink-0 rounded-full transition disabled:opacity-50"
        :class="enabled ? 'bg-secondary' : 'bg-gray-300'"
        @click="toggle"
      >
        <span class="absolute top-1 h-5 w-5 rounded-full bg-white shadow transition-all" :class="enabled ? 'left-6' : 'left-1'"></span>
      </button>
    </div>
    <p v-if="!authStore.user?.email" class="mt-3 text-xs text-gray-500">{{ t('profile.email_notifications_no_email') }}</p>
    <p v-if="saved" class="mt-3 text-sm text-green-700" role="status">{{ enabled ? t('profile.email_notifications_on') : t('profile.email_notifications_off') }}</p>
    <p v-if="error" class="mt-3 text-sm text-red-600" role="alert">{{ error }}</p>
  </div>
</template>
