<script setup>
const { t } = useI18n()
const authStore = useAuthStore()
const profileStore = useProfileStore()

const form = reactive({ name: '', email: '', phone: '', avatar: null })
const avatarInput = ref(null)
const avatarPreview = ref('')

watch(
  () => authStore.user,
  (user) => {
    if (user) {
      form.name = user.name
      form.email = user.email || ''
      form.phone = user.phone || ''
      avatarPreview.value = user.avatar_url || ''
    }
  },
  { immediate: true },
)

function onAvatarChange(event) {
  const file = event.target.files?.[0] || null
  form.avatar = file
  avatarPreview.value = file ? URL.createObjectURL(file) : authStore.user?.avatar_url || ''
}

async function save() {
  const data = { name: form.name, email: form.email || null, phone: form.phone || null }
  if (form.avatar) data.avatar = form.avatar

  const result = await profileStore.updateProfile(data, t('profile.saved'))

  if (result.success) {
    form.avatar = null
    if (avatarInput.value) avatarInput.value.value = ''
  }
}
</script>

<template>
  <div class="rounded-2xl border border-[#E7E6F0] bg-white p-6">
  <h2 class="mb-4 text-lg font-bold text-secondary">{{ t('profile.details_heading') }}</h2>
  <form class="flex flex-col gap-3" @submit.prevent="save">
    <div class="mb-1 flex items-center gap-4 rounded-xl bg-[#F6F6FA] p-3.5">
      <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full bg-secondary/10 text-xl font-bold text-secondary">
        <img v-if="avatarPreview" :src="avatarPreview" alt="" class="h-full w-full object-cover" />
        <span v-else>{{ form.name?.charAt(0).toUpperCase() }}</span>
      </div>
      <div class="flex flex-col items-start gap-1.5">
        <span class="text-sm font-semibold text-secondary">{{ t('profile.avatar_label') }}</span>
        <button
          type="button"
          class="rounded-full border border-[#D8D7E4] bg-white px-3.5 py-1.5 text-xs font-semibold text-secondary transition hover:border-secondary/50 hover:bg-secondary/5"
          @click="avatarInput?.click()"
        >
          {{ t('profile.avatar_choose') }}
        </button>
        <input
          id="profile-avatar"
          ref="avatarInput"
          type="file"
          accept="image/*"
          class="hidden"
          @change="onAvatarChange"
        />
      </div>
    </div>
    <p v-if="profileStore.errors.profile.avatar" class="text-red-600 text-sm" role="alert">
      {{ profileStore.errors.profile.avatar[0] }}
    </p>

    <label class="flex flex-col gap-1 font-semibold text-sm" for="profile-name">
      {{ t('profile.name_label') }}
      <input
        id="profile-name"
        v-model="form.name"
        type="text"
        required
        class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
      />
    </label>
    <p v-if="profileStore.errors.profile.name" class="text-red-600 text-sm" role="alert">
      {{ profileStore.errors.profile.name[0] }}
    </p>

    <label class="flex flex-col gap-1 font-semibold text-sm" for="profile-email">
      <span>
        {{ t('profile.email_label') }}
        <!-- A phone-only account can sign in without an e-mail. -->
        <span v-if="authStore.user?.phone_verified" class="font-normal text-gray-500">({{ t('profile.optional') }})</span>
      </span>
      <input
        id="profile-email"
        v-model="form.email"
        type="email"
        :required="!authStore.user?.phone_verified"
        class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
      />
    </label>
    <p v-if="profileStore.errors.profile.email" class="text-red-600 text-sm" role="alert">
      {{ profileStore.errors.profile.email[0] }}
    </p>

    <label class="flex flex-col gap-1 font-semibold text-sm" for="profile-phone">
      <span class="flex items-center gap-2">
        {{ t('profile.phone_label') }}
        <span v-if="authStore.user?.phone_verified" class="rounded-full bg-green-50 px-2 py-0.5 text-[11px] font-bold text-green-700">{{ t('profile.phone_verified') }}</span>
      </span>
      <!-- A verified (sign-in) number only changes by verifying the new one. -->
      <input
        id="profile-phone"
        v-model="form.phone"
        :readonly="authStore.user?.phone_verified"
        :class="{ 'bg-gray-50 text-gray-500': authStore.user?.phone_verified }"
        type="tel"
        :placeholder="t('profile.phone_placeholder')"
        class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
      />
    </label>
    <p v-if="profileStore.errors.profile.phone" class="text-red-600 text-sm" role="alert">
      {{ profileStore.errors.profile.phone[0] }}
    </p>

    <button
      type="submit"
      :disabled="profileStore.loading.profile"
      class="self-start rounded-md bg-secondary px-5 py-2 font-semibold text-white hover:bg-secondary/90 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
    >
      {{ profileStore.loading.profile ? t('profile.saving') : t('profile.save') }}
    </button>
    <p v-if="profileStore.messages.profile" class="text-secondary text-sm">{{ profileStore.messages.profile }}</p>
  </form>
  </div>
</template>
