<script setup>
/**
 * Add a verified phone to this account, so it can also sign in by SMS
 * code. Shown only when phone sign-in is configured and this account has
 * no verified phone yet (pages/profile.vue).
 */
import PhoneSignIn from '~/modules/auth/components/PhoneSignIn.vue'

const { t } = useI18n()
const done = ref(false)
</script>

<template>
  <div class="rounded-2xl border border-[#E7E6F0] bg-white p-6">
    <h2 class="mb-1 text-lg font-bold text-secondary">{{ t('profile.phone_verify_title') }}</h2>
    <p class="mb-4 text-sm text-[#6B697A]">{{ t('profile.phone_verify_hint') }}</p>
    <p v-if="done" class="text-sm text-green-700" role="status">{{ t('profile.phone_verify_done') }}</p>
    <PhoneSignIn v-else link @success="done = true" />
  </div>
</template>
