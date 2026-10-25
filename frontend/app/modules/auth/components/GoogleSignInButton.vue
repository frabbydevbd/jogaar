<script setup>
/**
 * Google's own "Sign in with Google" button (Google Identity Services).
 * Renders nothing unless an admin has set a Google OAuth client ID in Site
 * Settings. Google hands back an ID token (`credential`), which
 * authStore.loginWithGoogle() sends to the backend to verify and log in.
 *
 * The GIS script is loaded on first use, only on pages that show this
 * button. Its language is fixed by the script URL's `?hl=` — renderButton's
 * own `locale` option is ignored otherwise (verified: with no `hl`, Google
 * picked Bangla from the visitor's region even for locale "en") — so a
 * language switch reloads the script in the new language. `initialize()` is
 * called once per loaded script — Google warns on repeat calls — so the
 * callback goes through a module-level handler that always points at the
 * mounted button.
 */
const props = defineProps({
  // 'signin' (login page) or 'signup' (register page) — only changes the
  // button's wording ("Continue with" vs "Sign up with").
  context: { type: String, default: 'signin' },
})

const emit = defineEmits(['success'])

const { t, locale } = useI18n()
const authStore = useAuthStore()
const siteSettings = useSiteSettingsStore()

const clientId = computed(() => siteSettings.settings.google_client_id || '')
const buttonEl = ref(null)
const failed = ref(false)

async function handleCredential(response) {
  failed.value = false
  const result = await authStore.loginWithGoogle(response.credential)
  if (result.success) emit('success', result)
  else failed.value = true
}

function render() {
  const google = window.google?.accounts?.id
  if (!google || !buttonEl.value) return

  buttonEl.value.innerHTML = ''
  google.renderButton(buttonEl.value, {
    type: 'standard',
    theme: 'outline',
    size: 'large',
    shape: 'pill',
    text: props.context === 'signup' ? 'signup_with' : 'continue_with',
    logo_alignment: 'center',
    // GIS accepts 200–400px; fill the form's width.
    width: Math.min(400, Math.max(200, buttonEl.value.clientWidth || 320)),
    locale: locale.value === 'bn' ? 'bn' : 'en',
  })
}

async function setup() {
  if (!clientId.value) return

  try {
    await loadGoogleScript(locale.value === 'bn' ? 'bn' : 'en')
  } catch {
    failed.value = true
    return
  }

  activeHandler = handleCredential
  if (initializedFor !== clientId.value) {
    window.google.accounts.id.initialize({
      client_id: clientId.value,
      callback: (response) => activeHandler?.(response),
      context: props.context,
      ux_mode: 'popup',
      use_fedcm_for_button: true,
    })
    initializedFor = clientId.value
  }
  render()
}

onMounted(setup)

onBeforeUnmount(() => {
  if (activeHandler === handleCredential) activeHandler = null
})

// Google renders the button's text itself, in the script's language — a
// language switch reloads the script (see loadGoogleScript) and re-renders.
watch(locale, () => nextTick(setup))
</script>

<script>
let scriptPromise = null
let scriptHl = null
let initializedFor = null
let activeHandler = null

function loadGoogleScript(hl) {
  if (scriptPromise && scriptHl === hl) return scriptPromise

  // A different language: drop the loaded library so the new one (and a
  // fresh initialize()) takes over. GIS keeps some global state, so it then
  // logs "initialize() is called multiple times … only the last initialized
  // instance will be used" — harmless: the last instance is the one we want.
  document.querySelectorAll('script[data-gsi-client]').forEach((el) => el.remove())
  if (window.google?.accounts) delete window.google.accounts
  initializedFor = null
  scriptHl = hl

  scriptPromise = new Promise((resolve, reject) => {
    const script = document.createElement('script')
    script.src = `https://accounts.google.com/gsi/client?hl=${hl}`
    script.async = true
    script.dataset.gsiClient = ''
    script.onload = () => resolve()
    script.onerror = () => {
      scriptPromise = null
      scriptHl = null
      reject(new Error('Google Identity Services failed to load'))
    }
    document.head.appendChild(script)
  })
  return scriptPromise
}
</script>

<template>
  <div v-if="clientId" class="flex flex-col gap-3">
    <div class="flex items-center gap-3 text-xs font-semibold tracking-wide text-secondary/50 uppercase">
      <span class="h-px flex-1 bg-secondary/15"></span>
      {{ t('auth.or_divider') }}
      <span class="h-px flex-1 bg-secondary/15"></span>
    </div>

    <!-- Google draws its button into this box; the min-height stops the
         form from jumping while the script loads. -->
    <div ref="buttonEl" class="flex min-h-[44px] w-full justify-center" :aria-busy="authStore.loading"></div>

    <p v-if="authStore.errors.credential" class="text-red-600 text-sm" role="alert">{{ authStore.errors.credential[0] }}</p>
    <p v-else-if="failed" class="text-red-600 text-sm" role="alert">{{ t('auth.google_failed') }}</p>
  </div>
</template>
