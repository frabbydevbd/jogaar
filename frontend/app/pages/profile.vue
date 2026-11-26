<script setup>
import PhoneVerifyCard from '~/modules/profile/components/PhoneVerifyCard.vue'
import NotificationPrefsCard from '~/modules/profile/components/NotificationPrefsCard.vue'
import ChangePasswordCard from '~/modules/profile/components/ChangePasswordCard.vue'
import ProfileCard from '~/modules/profile/components/ProfileCard.vue'

// Auth is fully gated by middleware now — plugins/auth.js already resolved
// the current user before this page rendered, so no in-page login-required
// check is needed (see middleware/auth.js).
definePageMeta({ middleware: ['auth'] })

const authStore = useAuthStore()
const siteSettings = useSiteSettingsStore()

// Decided once, when the page opens: verifying flips phone_verified, and
// the card must stay to show its "verified" confirmation.
const offerPhoneVerify = siteSettings.phoneLoginEnabled && !authStore.user?.phone_verified
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
   <div class="mx-auto max-w-xl">
    <div v-reveal class="mb-8 flex items-center gap-4">
      <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full bg-secondary text-2xl font-bold text-white">
        <img v-if="authStore.user?.avatar_url" :src="authStore.user.avatar_url" alt="" class="h-full w-full object-cover" />
        <span v-else>{{ authStore.user?.name?.charAt(0).toUpperCase() }}</span>
      </div>
      <div class="min-w-0">
        <h1 class="truncate text-xl font-bold text-secondary">{{ authStore.user?.name }}</h1>
        <p v-if="authStore.user?.email" class="truncate text-sm text-[#9B99A8]">{{ authStore.user.email }}</p>
        <p v-if="authStore.user?.phone" class="truncate text-sm text-[#9B99A8]">{{ authStore.user.phone }}</p>
      </div>
    </div>

    <div v-reveal-stagger class="flex flex-col gap-6">
      <ProfileCard />
      <PhoneVerifyCard v-if="offerPhoneVerify" />
      <NotificationPrefsCard />
      <ChangePasswordCard v-if="authStore.user?.email" />
    </div>
   </div>
  </div>
</template>
