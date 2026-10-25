<script setup>
/**
 * Every error page — an unknown URL (Nuxt's router 404), a page's own
 * `throw createError({ statusCode: 404, statusMessage: t('problems.not_found') })`,
 * or an unhandled 500. Rendered inside the default layout so the header,
 * footer and Que stay put; any NuxtLink navigation from here clears the
 * error automatically (nuxt/dist/pages/runtime/plugins/router.js).
 *
 * Nuxt 4 errors carry `status`/`statusText`; older call sites still pass
 * `statusCode`/`statusMessage`, so both are read.
 */
import AppButton from '~/components/ui/AppButton.vue'

const props = defineProps({
  error: { type: Object, required: true },
})

const { t } = useI18n()
const route = useRoute()

// Nuxt renders this component *instead of* app.vue on an error, so the
// site-wide head (lang, title template, GA/GTM/Pixel) has to be set here
// too — otherwise 404s would never reach analytics.
useSiteHead()

const code = computed(() => Number(props.error?.status ?? props.error?.statusCode) || 500)

// One copy block per status family; anything unlisted gets the generic one.
const KINDS = { 401: 'unauthorized', 403: 'forbidden', 404: 'not_found', 429: 'too_many', 500: 'server', 503: 'unavailable' }
const kind = computed(() => KINDS[code.value] || (code.value >= 500 ? 'server' : 'generic'))

// A page's own 404 message ("Problem not found.") is already translated and
// more specific than ours, so it's shown too. Nuxt's router 404 message
// ("Page not found: /x") is English-only and just repeats the URL — skipped.
const message = computed(() => props.error?.statusText || props.error?.statusMessage || '')
const detail = computed(() => (code.value === 404 && message.value && !message.value.startsWith('Page not found') ? message.value : ''))
const requestedPath = computed(() => props.error?.data?.path || route.fullPath)

const isDev = import.meta.dev

const canRetry = computed(() => ['server', 'unavailable', 'too_many', 'generic'].includes(kind.value))

// history.length is client-only — decided after mount so SSR and the
// first client render agree.
const canGoBack = ref(false)
onMounted(() => {
  canGoBack.value = window.history.length > 1
})

const searchQuery = ref('')
function search() {
  const q = searchQuery.value.trim()
  clearError({ redirect: q ? `/search?q=${encodeURIComponent(q)}` : '/search' })
}

function goBack() {
  clearError()
  useRouter().back()
}

function retry() {
  reloadNuxtApp({ path: route.fullPath, force: true })
}

const jumpLinks = computed(() => [
  { to: '/problems', label: t('nav.problems') },
  { to: '/solutions', label: t('nav.solutions') },
  { to: '/builders', label: t('nav.builders') },
  { to: '/categories', label: t('nav.categories') },
  { to: '/faq', label: t('nav.faq') },
])

useSeoMeta({
  title: () => t(`errors.${kind.value}.title`),
  robots: 'noindex',
})
</script>

<template>
  <NuxtLayout>
    <section class="relative overflow-hidden">
      <!-- Same palette as the homepage hero, held still and softened. -->
      <div class="error-glow pointer-events-none absolute inset-0 -top-[140px] -z-10" aria-hidden="true"></div>

      <div class="mx-auto flex min-h-[70vh] max-w-[720px] flex-col items-center px-6 pt-20 pb-24 text-center sm:pt-24">
        <span class="inline-flex items-center gap-2 rounded-full bg-white/70 px-3.5 py-1.5 text-[12.5px] font-semibold text-secondary shadow-[0_6px_18px_-10px_rgba(19,78,108,0.35)] backdrop-blur">
          <span class="h-1.5 w-1.5 rounded-full bg-primary"></span>
          {{ t('errors.label', { code }) }}
        </span>

        <div class="relative mt-6">
          <p class="error-code select-none text-[112px] font-extrabold leading-none tracking-tight sm:text-[168px]" aria-hidden="true">{{ code }}</p>
          <span class="absolute -right-3 -bottom-1 flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-secondary shadow-[0_18px_40px_-18px_rgba(19,78,108,0.45)] sm:h-16 sm:w-16" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <template v-if="kind === 'not_found'"><circle cx="11" cy="11" r="7" /><line x1="21" y1="21" x2="16.65" y2="16.65" /><line x1="8.5" y1="11" x2="13.5" y2="11" /></template>
              <template v-else-if="kind === 'unauthorized'"><rect x="4" y="11" width="16" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0v4" /></template>
              <template v-else-if="kind === 'forbidden'"><circle cx="12" cy="12" r="9" /><line x1="5.6" y1="5.6" x2="18.4" y2="18.4" /></template>
              <template v-else-if="kind === 'too_many'"><circle cx="12" cy="12" r="9" /><polyline points="12 7 12 12 15 14" /></template>
              <template v-else-if="kind === 'unavailable'"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z" /></template>
              <template v-else><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" /><line x1="12" y1="9" x2="12" y2="13" /><line x1="12" y1="17" x2="12.01" y2="17" /></template>
            </svg>
          </span>
        </div>

        <h1 class="mt-8 text-[28px] font-extrabold leading-tight text-secondary sm:text-[36px]">{{ t(`errors.${kind}.title`) }}</h1>
        <p class="mt-3 max-w-[520px] text-[15.5px] leading-relaxed text-[#5B6B78]">{{ t(`errors.${kind}.text`) }}</p>

        <p v-if="detail || kind === 'not_found'" class="mt-4 flex flex-wrap items-center justify-center gap-2 text-[13px] text-[#6B697A]">
          <span v-if="detail" class="font-semibold text-secondary">{{ detail }}</span>
          <code v-if="kind === 'not_found'" class="max-w-full truncate rounded-lg bg-white/80 px-2.5 py-1 font-mono text-[12.5px] text-secondary/80">{{ requestedPath }}</code>
        </p>

        <form v-if="kind === 'not_found'" class="mt-8 flex w-full max-w-[480px] items-center gap-2 rounded-full bg-white p-1.5 pl-5 shadow-[0_18px_40px_-22px_rgba(19,78,108,0.35)]" role="search" @submit.prevent="search">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" class="shrink-0 text-secondary/50" aria-hidden="true"><circle cx="11" cy="11" r="7" /><line x1="21" y1="21" x2="16.65" y2="16.65" /></svg>
          <input
            v-model="searchQuery"
            type="search"
            :placeholder="t('errors.search_placeholder')"
            :aria-label="t('errors.search_placeholder')"
            class="min-w-0 flex-1 bg-transparent py-2 text-[14.5px] text-secondary placeholder:text-[#8A97A2] focus:outline-none"
          />
          <button type="submit" class="shrink-0 rounded-full bg-secondary px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-secondary/90 focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1">
            {{ t('errors.search_button') }}
          </button>
        </form>

        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
          <AppButton v-if="kind === 'unauthorized'" :to="$localePath({ path: '/login', query: { redirect: route.fullPath } })" variant="dark" size="lg">{{ t('errors.login') }}</AppButton>
          <AppButton v-if="canRetry" variant="dark" size="lg" @click="retry">{{ t('errors.retry') }}</AppButton>
          <AppButton :to="$localePath('/')" :variant="kind === 'not_found' || kind === 'forbidden' ? 'dark' : 'outline'" size="lg">{{ t('errors.home') }}</AppButton>
          <button
            v-if="canGoBack"
            type="button"
            class="rounded-full px-4 py-3 text-[14.5px] font-semibold text-secondary/70 transition hover:text-secondary focus:outline-none focus:ring-2 focus:ring-secondary"
            @click="goBack"
          >
            ← {{ t('errors.back') }}
          </button>
        </div>

        <div v-if="kind === 'not_found'" class="mt-10 flex flex-col items-center gap-3">
          <span class="text-[12px] font-bold tracking-wider text-secondary/50 uppercase">{{ t('errors.jump_to') }}</span>
          <div class="flex flex-wrap justify-center gap-2">
            <NuxtLink
              v-for="link in jumpLinks"
              :key="link.to"
              :to="$localePath(link.to)"
              class="rounded-full border border-[#E7E6F0] bg-white px-4 py-2 text-[13.5px] font-semibold text-secondary transition hover:-translate-y-0.5 hover:border-primary"
            >
              {{ link.label }}
            </NuxtLink>
          </div>
        </div>

        <!-- Developers only: the raw error, never shown in production. -->
        <details v-if="isDev" class="mt-12 w-full max-w-[640px] rounded-xl border border-dashed border-secondary/25 bg-white/60 p-4 text-left text-[12.5px]">
          <summary class="cursor-pointer font-semibold text-secondary/70">Debug details (dev only)</summary>
          <p class="mt-2 font-mono text-secondary">{{ code }} · {{ message || error.message }}</p>
          <pre v-if="error.stack" class="mt-2 max-h-64 overflow-auto font-mono text-[11.5px] whitespace-pre-wrap text-[#6B697A]">{{ error.stack }}</pre>
        </details>
      </div>
    </section>
  </NuxtLayout>
</template>

<style scoped>
.error-glow {
  background:
    radial-gradient(60% 50% at 50% 30%, rgba(111, 198, 214, 0.45) 0%, rgba(111, 198, 214, 0) 70%),
    linear-gradient(180deg, #eef9fb 0%, #f6f6fa 75%);
}

.error-code {
  background: linear-gradient(135deg, #134e6c 0%, #2b7f98 45%, #5ac4d4 100%);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}
</style>
