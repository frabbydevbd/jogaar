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
  <form class="flex flex-col gap-3" @submit.prevent="save">
    <h2 class="text-lg font-semibold">{{ t('profile.change_password') }}</h2>

    <label class="flex flex-col gap-1 font-semibold text-sm" for="current-password">
      {{ t('profile.current_password_label') }}
      <input
        id="current-password"
        v-model="form.current_password"
        type="password"
        required
        class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"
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
        class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"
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
        class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />
    </label>

    <button
      type="submit"
      :disabled="profileStore.loading.password"
      class="self-start rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
    >
      {{ profileStore.loading.password ? t('profile.saving') : t('profile.save') }}
    </button>
    <p v-if="profileStore.messages.password" class="text-emerald-700 text-sm">{{ profileStore.messages.password }}</p>
  </form>
</template>
