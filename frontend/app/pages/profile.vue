<script setup>
import ChangePasswordCard from '~/modules/profile/components/ChangePasswordCard.vue'
import ProfileCard from '~/modules/profile/components/ProfileCard.vue'

// Auth is fully gated by middleware now — plugins/auth.js already resolved
// the current user before this page rendered, so no in-page login-required
// check is needed (see middleware/auth.js).
definePageMeta({ middleware: ['auth'] })

const { t } = useI18n()
</script>

<template>
  <div class="max-w-md mx-auto px-4 py-8">
    <h1 class="text-2xl font-semibold mb-6">{{ t('profile.title') }}</h1>

    <ProfileCard />
    <ChangePasswordCard />
  </div>
</template>
