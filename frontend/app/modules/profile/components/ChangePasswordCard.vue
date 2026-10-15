<script setup>
const { t } = useI18n()
const profileStore = useProfileStore()

const form = reactive({ current_password: '', password: '', password_confirmation: '' })

async function save() {
  const result = await profileStore.changePassword(form, t('profile.password_changed'))

  if (result.success) {
    form.current_password = ''
    form.password = ''
    form.password_confirmation = ''
  }
}
</script>

<template>
  <div class="rounded-2xl border border-[#E7E6F0] bg-white p-6">
  <h2 class="mb-4 text-lg font-bold text-secondary">{{ t('profile.change_password') }}</h2>
  <form class="flex flex-col gap-3" @submit.prevent="save">
    <label class="flex flex-col gap-1 font-semibold text-sm" for="current-password">
      {{ t('profile.current_password_label') }}
      <input
        id="current-password"
        v-model="form.current_password"
        type="password"
        required
        class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
      />
    </label>
    <p v-if="profileStore.errors.password.current_password" class="text-red-600 text-sm" role="alert">
      {{ profileStore.errors.password.current_password[0] }}
    </p>

    <label class="flex flex-col gap-1 font-semibold text-sm" for="new-password">
      {{ t('profile.new_password_label') }}
      <input
        id="new-password"
        v-model="form.password"
        type="password"
        required
        class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
      />
    </label>
    <p v-if="profileStore.errors.password.password" class="text-red-600 text-sm" role="alert">
      {{ profileStore.errors.password.password[0] }}
    </p>

    <label class="flex flex-col gap-1 font-semibold text-sm" for="confirm-password">
      {{ t('profile.confirm_password_label') }}
      <input
        id="confirm-password"
        v-model="form.password_confirmation"
        type="password"
        required
        class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
      />
    </label>

    <button
      type="submit"
      :disabled="profileStore.loading.password"
      class="self-start rounded-md bg-secondary px-5 py-2 font-semibold text-white hover:bg-secondary/90 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
    >
      {{ profileStore.loading.password ? t('profile.saving') : t('profile.save') }}
    </button>
    <p v-if="profileStore.messages.password" class="text-secondary text-sm">{{ profileStore.messages.password }}</p>
  </form>
  </div>
</template>
