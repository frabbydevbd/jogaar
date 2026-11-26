<script setup>
/**
 * Phone + OTP — sign in / sign up (`context`) or, with `link`, add a
 * verified phone to the logged-in account. Rendered only when
 * siteSettings.phoneLoginEnabled (an SMS provider is configured on the
 * server); callers check that. Two steps: number → 6-digit code. A new
 * number needs a name — asked up front on sign-up, or when the server
 * says so on sign-in (the code stays valid meanwhile).
 */
const props = defineProps({
  context: { type: String, default: 'signin' }, // 'signin' | 'signup'
  link: { type: Boolean, default: false },
})

const emit = defineEmits(['success'])

const { t } = useI18n()
const authStore = useAuthStore()

const step = ref('phone') // 'phone' | 'code'
const phone = ref('')
const sentTo = ref('')
const code = ref('')
const name = ref('')
const needsName = ref(props.context === 'signup' && !props.link)
const resendIn = ref(0)
const codeInput = ref(null)
let timer = null

// The server's messages are English; this flow is for everyone, so the
// known ones are shown in the page's language (numbers carried over).
const KNOWN_ERRORS = [
  [/isn't right\. (\d+) attempts left/, (m) => t('auth.phone.err_wrong_code', { left: m[1] })],
  [/Too many wrong attempts/, () => t('auth.phone.err_too_many_attempts')],
  [/expired/, () => t('auth.phone.err_expired')],
  [/Please wait (\d+) seconds/, (m) => t('auth.phone.err_wait', { seconds: m[1] })],
  [/valid Bangladeshi mobile number/, () => t('auth.phone.err_invalid_number')],
  [/Too many codes requested/, () => t('auth.phone.err_hourly_limit')],
  [/couldn't send the code/, () => t('auth.phone.err_send_failed')],
  [/already used by another account/, () => t('auth.phone.err_number_taken')],
  [/deactivated/, () => t('auth.phone.err_deactivated')],
  [/6-digit code/, () => t('auth.phone.err_code_format')],
]

function error(field) {
  const message = authStore.phoneErrors?.[field]?.[0]
  if (!message) return null
  // "Tell us your name…" — the name field that just appeared says it already.
  if (field === 'name') return null
  for (const [pattern, translate] of KNOWN_ERRORS) {
    const match = message.match(pattern)
    if (match) return translate(match)
  }
  return message
}

function startCountdown(seconds) {
  clearInterval(timer)
  resendIn.value = seconds
  timer = setInterval(() => {
    resendIn.value = Math.max(0, resendIn.value - 1)
    if (!resendIn.value) clearInterval(timer)
  }, 1000)
}

onBeforeUnmount(() => clearInterval(timer))

async function sendCode() {
  const result = await authStore.requestPhoneCode(phone.value, { link: props.link })
  if (!result.success) return

  sentTo.value = result.data.phone
  step.value = 'code'
  code.value = ''
  startCountdown(result.data.resend_after || 60)
  nextTick(() => codeInput.value?.focus())
}

async function verify() {
  const result = await authStore.verifyPhoneCode(
    { phone: sentTo.value || phone.value, code: code.value, name: needsName.value ? name.value : null },
    { link: props.link },
  )

  if (result.success) {
    emit('success', result)
    return
  }

  // A brand-new number: the server asks for a name; the code is still good.
  if (authStore.phoneErrors?.name) needsName.value = true
}

function changeNumber() {
  step.value = 'phone'
  authStore.phoneErrors = {}
}
</script>

<template>
  <div>
    <!-- Step 1: number -->
    <form v-if="step === 'phone'" class="flex flex-col gap-3" @submit.prevent="sendCode">
      <label v-if="needsName && !link" class="flex flex-col gap-1 text-sm font-semibold" for="phone-name">
        {{ t('auth.name_label') }}
        <input
          id="phone-name"
          v-model="name"
          type="text"
          autocomplete="name"
          required
          class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
        />
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="phone-number">
        {{ t('auth.phone.number_label') }}
        <input
          id="phone-number"
          v-model="phone"
          type="tel"
          inputmode="tel"
          autocomplete="tel"
          required
          :placeholder="t('auth.phone.number_placeholder')"
          class="font-normal border border-gray-300 rounded-md px-3 py-2 tracking-wide focus:outline-none focus:ring-2 focus:ring-secondary"
        />
      </label>
      <p v-if="error('phone')" class="text-red-600 text-sm" role="alert">{{ error('phone') }}</p>
      <p class="text-xs text-gray-500">{{ t('auth.phone.sms_note') }}</p>

      <button
        type="submit"
        :disabled="authStore.phoneLoading || !phone.trim()"
        class="rounded-md bg-secondary px-5 py-2 font-semibold text-white hover:bg-secondary/90 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
      >
        {{ authStore.phoneLoading ? t('auth.phone.sending') : t('auth.phone.send_code') }}
      </button>
    </form>

    <!-- Step 2: code -->
    <form v-else class="flex flex-col gap-3" @submit.prevent="verify">
      <p class="text-sm text-gray-700" role="status">
        {{ t('auth.phone.code_sent', { phone: sentTo }) }}
        <button type="button" class="ml-1 font-semibold text-secondary hover:underline" @click="changeNumber">{{ t('auth.phone.change_number') }}</button>
      </p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="phone-code">
        {{ t('auth.phone.code_label') }}
        <input
          id="phone-code"
          ref="codeInput"
          v-model="code"
          type="text"
          inputmode="numeric"
          autocomplete="one-time-code"
          pattern="[0-9]*"
          maxlength="6"
          required
          placeholder="••••••"
          class="font-normal border border-gray-300 rounded-md px-3 py-2 text-center text-lg tracking-[0.5em] focus:outline-none focus:ring-2 focus:ring-secondary"
        />
      </label>
      <p v-if="error('code')" class="text-red-600 text-sm" role="alert">{{ error('code') }}</p>

      <label v-if="needsName && !link" class="flex flex-col gap-1 text-sm font-semibold" for="phone-name-2">
        {{ t('auth.phone.name_for_new_account') }}
        <input
          id="phone-name-2"
          v-model="name"
          type="text"
          autocomplete="name"
          required
          class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary"
        />
      </label>
      <p v-if="error('name')" class="text-red-600 text-sm" role="alert">{{ error('name') }}</p>

      <button
        type="submit"
        :disabled="authStore.phoneLoading || code.trim().length !== 6 || (needsName && !link && !name.trim())"
        class="rounded-md bg-secondary px-5 py-2 font-semibold text-white hover:bg-secondary/90 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
      >
        {{ authStore.phoneLoading ? t('auth.phone.verifying') : (link ? t('auth.phone.verify_link') : t('auth.phone.verify')) }}
      </button>

      <button
        type="button"
        :disabled="resendIn > 0 || authStore.phoneLoading"
        class="self-start text-sm font-semibold text-secondary hover:underline disabled:text-gray-400 disabled:no-underline"
        @click="sendCode"
      >
        {{ resendIn > 0 ? t('auth.phone.resend_in', { seconds: resendIn }) : t('auth.phone.resend') }}
      </button>
    </form>
  </div>
</template>
