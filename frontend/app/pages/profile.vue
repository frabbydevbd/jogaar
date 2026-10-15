<script setup>
import ChangePasswordCard from '~/modules/profile/components/ChangePasswordCard.vue'
import ProfileCard from '~/modules/profile/components/ProfileCard.vue'

// Auth is fully gated by middleware now — plugins/auth.js already resolved
// the current user before this page rendered, so no in-page login-required
// check is needed (see middleware/auth.js).
definePageMeta({ middleware: ['auth'] })

const authStore = useAuthStore()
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
        <p class="truncate text-sm text-[#9B99A8]">{{ authStore.user?.email }}</p>
        <p v-if="authStore.user?.phone" class="truncate text-sm text-[#9B99A8]">{{ authStore.user.phone }}</p>
      </div>
    </div>

    <div v-reveal-stagger class="flex flex-col gap-6">
      <ProfileCard />
      <ChangePasswordCard />
    </div>
   </div>
  </div>
</template>
