<script setup>
const { t } = useI18n()
const authStore = useAuthStore()
const profileStore = useProfileStore()

const form = reactive({ name: '', email: '' })

watch(
  () => authStore.user,
  (user) => {
    if (user) {
      form.name = user.name
      form.email = user.email
    }
  },
  { immediate: true },
)

function save() {
  return profileStore.updateProfile(form, t('profile.saved'))
}
</script>

<template>
  <form class="flex flex-col gap-3 mb-8" @submit.prevent="save">
    <label class="flex flex-col gap-1 font-semibold text-sm" for="profile-name">
      {{ t('profile.name_label') }}
      <input
        id="profile-name"
        v-model="form.name"
        type="text"
        required
        class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />
    </label>
    <p v-if="profileStore.errors.profile.name" class="text-red-600 text-sm" role="alert">
      {{ profileStore.errors.profile.name[0] }}
    </p>

    <label class="flex flex-col gap-1 font-semibold text-sm" for="profile-email">
      {{ t('profile.email_label') }}
      <input
        id="profile-email"
        v-model="form.email"
        type="email"
        required
        class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />
    </label>
    <p v-if="profileStore.errors.profile.email" class="text-red-600 text-sm" role="alert">
      {{ profileStore.errors.profile.email[0] }}
    </p>

    <button
      type="submit"
      :disabled="profileStore.loading.profile"
      class="self-start rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
    >
      {{ profileStore.loading.profile ? t('profile.saving') : t('profile.save') }}
    </button>
    <p v-if="profileStore.messages.profile" class="text-emerald-700 text-sm">{{ profileStore.messages.profile }}</p>
  </form>
</template>
