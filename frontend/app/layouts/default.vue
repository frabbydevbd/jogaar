<script setup>
import AppButton from '~/components/ui/AppButton.vue'

const { t, locale, locales, setLocale } = useI18n()
const authStore = useAuthStore()
const router = useRouter()
const localePath = useLocalePath()
const cmsStore = useCmsStore()
const notificationsStore = useNotificationsStore()

// The layout component instance persists across client-side route changes
// (it isn't re-mounted per page), so this top-level fetch — same SSR-first
// pattern as every page's own await — effectively runs once per app
// lifecycle, not once per page.
await cmsStore.fetchPages()

function displayPageTitle(page) {
  return locale.value === 'bn' ? page.title_bn || page.title : page.title
}

// Footer columns. "how-it-works" has its own fixed route (not
// /pages/{slug}), so it's linked directly and skipped here; privacy/terms
// go under Legal, every other published CMS page under Company.
const LEGAL_PAGE_SLUGS = ['privacy', 'terms']
const legalCmsPages = computed(() => cmsStore.pages.filter((page) => LEGAL_PAGE_SLUGS.includes(page.slug)))
const companyCmsPages = computed(() => cmsStore.pages.filter((page) => page.slug !== 'how-it-works' && !LEGAL_PAGE_SLUGS.includes(page.slug)))

// Official profiles from admin Site Settings, labelled by their domain.
const siteSettingsStore = useSiteSettingsStore()
const socialLinks = computed(() => (siteSettingsStore.settings.social_profile_urls || []).map((url) => {
  let label = url
  try {
    label = new URL(url).hostname.replace(/^www\./, '').replace(/\.com$/, '')
  } catch {}
  return { url, label: label.charAt(0).toUpperCase() + label.slice(1) }
}))

const menuOpen = ref(false)
const mobileMenuOpen = ref(false)
const navbarEl = ref(null)
const userMenuEl = ref(null)

// A one-time drop-in on first load only — the layout instance persists
// across client-side route changes (see the fetchPages() comment above),
// so this never re-fires on every navigation, just the initial page load.
onMounted(() => {
  const { $gsap } = useNuxtApp()
  if ($gsap && navbarEl.value) {
    $gsap.fromTo(navbarEl.value, { opacity: 0, y: -24 }, { opacity: 1, y: 0, duration: 0.6, ease: 'power2.out' })
  }

  // Client-only (not SSR-awaited): a badge count isn't SEO-relevant and
  // shouldn't block the layout's initial render for every page on the
  // site. Guarded on authStore.user since a guest has no notifications.
  if (authStore.user) notificationsStore.fetchUnreadCount()

  document.addEventListener('click', closeUserMenuOnOutsideClick)
})

onUnmounted(() => {
  document.removeEventListener('click', closeUserMenuOnOutsideClick)
})

function closeUserMenuOnOutsideClick(event) {
  if (menuOpen.value && userMenuEl.value && !userMenuEl.value.contains(event.target)) {
    menuOpen.value = false
  }
}

async function logout() {
  menuOpen.value = false
  await authStore.logout()
  router.push(localePath('/'))
}

function toggleLocale() {
  const next = locale.value === 'bn' ? 'en' : 'bn'
  useTracking().trackEvent('language_switched', { language: next })
  // With per-language URLs (prefix_except_default) setLocale also moves to
  // the same page's URL in the other language and saves the choice.
  setLocale(next)
}
</script>

<template>
  <div class="flex min-h-screen flex-col">
    <!-- Floating pill navbar — Design canvas "Jogaar Homepage Redesign",
         Main.dc.html `.navbar-shell`/`.navbar`. -->
    <div class="sticky top-[18px] z-40 px-6">
      <header ref="navbarEl" class="mx-auto flex max-w-[1180px] flex-nowrap items-center justify-between gap-2 rounded-full bg-white py-2 pr-2 pl-4 shadow-[0_18px_40px_-22px_rgba(19,78,108,0.22),0_2px_8px_-2px_rgba(19,78,108,0.06)] sm:gap-5 sm:pl-[22px]">
        <NuxtLink :to="$localePath('/')" class="flex min-w-0 shrink items-center gap-2.5">
          <span class="truncate text-base font-extrabold text-secondary sm:text-lg">{{ t('nav.site_name') }}</span>
        </NuxtLink>

        <nav class="hidden items-center gap-7 text-[14.5px] font-medium text-[#4B4A57] xl:flex">
          <NuxtLink :to="$localePath('/problems')" class="transition hover:text-secondary">{{ t('nav.problems') }}</NuxtLink>
          <NuxtLink :to="$localePath('/solutions')" class="transition hover:text-secondary">{{ t('nav.solutions') }}</NuxtLink>
          <NuxtLink :to="$localePath('/builders')" class="transition hover:text-secondary">{{ t('nav.builders') }}</NuxtLink>
        </nav>

        <div class="flex shrink-0 items-center gap-2">
          <!-- Desktop-only labeled CTA for guests — below `xl` this moves
               inside the hamburger dropdown instead (see below), rather
               than shrinking to an icon-only button that then sat next to
               an orphaned, separately-centered language line (a real
               report: the language toggle had no good home at this
               width). -->
          <div v-if="!authStore.user" class="hidden xl:block">
            <AppButton :to="$localePath('/problems/submit')" variant="dark">{{ t('nav.submit_problem') }}</AppButton>
          </div>

          <div class="relative shrink-0 xl:hidden" @mouseenter="mobileMenuOpen = true" @mouseleave="mobileMenuOpen = false">
            <button
              type="button"
              class="flex h-9 w-9 items-center justify-center rounded-full bg-secondary/10 text-secondary transition hover:bg-secondary/20"
              :aria-expanded="mobileMenuOpen"
              aria-haspopup="true"
              :aria-label="t('nav.menu_label')"
              @click="mobileMenuOpen = !mobileMenuOpen"
            >
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="7" x2="20" y2="7"></line><line x1="4" y1="12" x2="20" y2="12"></line><line x1="4" y1="17" x2="20" y2="17"></line></svg>
            </button>

            <div v-if="mobileMenuOpen" class="absolute right-0 z-10 mt-2 w-56 rounded-2xl border border-gray-100 bg-white py-1.5 text-sm shadow-[0_18px_40px_-22px_rgba(19,78,108,0.3)]">
              <NuxtLink :to="$localePath('/problems')" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="mobileMenuOpen = false">{{ t('nav.problems') }}</NuxtLink>
              <NuxtLink :to="$localePath('/solutions')" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="mobileMenuOpen = false">{{ t('nav.solutions') }}</NuxtLink>
              <NuxtLink :to="$localePath('/builders')" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="mobileMenuOpen = false">{{ t('nav.builders') }}</NuxtLink>
              <NuxtLink
                v-if="!authStore.user"
                :to="$localePath('/problems/submit')"
                class="block px-4 py-2 font-semibold text-secondary hover:bg-secondary/5"
                @click="mobileMenuOpen = false"
              >
                {{ t('nav.submit_problem') }}
              </NuxtLink>
              <div class="my-1.5 border-t border-gray-100"></div>
              <button type="button" class="flex w-full items-center justify-between px-4 py-2 text-left text-gray-700 hover:bg-gray-50" @click="toggleLocale">
                <span>{{ t('nav.language_switcher_label') }}</span>
                <span class="font-semibold text-secondary">{{ locale === 'bn' ? 'EN' : 'বাং' }}</span>
              </button>
            </div>
          </div>

          <div v-if="authStore.user" ref="userMenuEl" class="relative shrink-0">
            <button
              type="button"
              class="relative flex h-9 w-9 items-center justify-center overflow-hidden rounded-full bg-secondary/10 text-sm font-bold text-secondary transition hover:bg-secondary/20"
              :aria-expanded="menuOpen"
              aria-haspopup="true"
              :aria-label="authStore.user.name"
              @click="menuOpen = !menuOpen"
            >
              <img v-if="authStore.user.avatar_url" :src="authStore.user.avatar_url" alt="" class="h-full w-full object-cover" />
              <span v-else>{{ authStore.user.name.charAt(0).toUpperCase() }}</span>
              <span
                v-if="notificationsStore.unreadCount > 0"
                class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white"
                aria-hidden="true"
              >
                {{ notificationsStore.unreadCount > 9 ? '9+' : notificationsStore.unreadCount }}
              </span>
            </button>

            <div v-if="menuOpen" class="absolute right-0 z-10 mt-2 w-48 rounded-2xl border border-gray-100 bg-white py-1.5 text-sm shadow-[0_18px_40px_-22px_rgba(19,78,108,0.3)]">
              <NuxtLink :to="$localePath('/profile')" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="menuOpen = false">{{ t('nav.profile') }}</NuxtLink>
              <NuxtLink :to="$localePath('/problems/submit')" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="menuOpen = false">{{ t('nav.submit_problem') }}</NuxtLink>
              <NuxtLink :to="$localePath('/account/problems')" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="menuOpen = false">{{ t('nav.my_problems') }}</NuxtLink>
              <NuxtLink :to="$localePath('/account/solutions')" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="menuOpen = false">{{ t('nav.my_solutions') }}</NuxtLink>
              <NuxtLink :to="$localePath('/account/notifications')" class="flex items-center justify-between px-4 py-2 text-gray-700 hover:bg-gray-50" @click="menuOpen = false">
                <span>{{ t('nav.notifications') }}</span>
                <span v-if="notificationsStore.unreadCount > 0" class="rounded-full bg-secondary/10 px-1.5 py-0.5 text-xs font-semibold text-secondary">
                  {{ notificationsStore.unreadCount > 9 ? '9+' : notificationsStore.unreadCount }}
                </span>
              </NuxtLink>
              <button type="button" class="block w-full px-4 py-2 text-left text-gray-700 hover:bg-gray-50" @click="logout">{{ t('nav.logout') }}</button>
            </div>
          </div>
        </div>
      </header>
    </div>

    <!-- Fixed language edge tab — shown only at `xl:flex` (≥1280px), the
         width where page content (max-w-[1180px] + padding) actually
         clears it. Below that, the hamburger dropdown's own language row
         covers it instead; both this and the desktop pill nav share the
         same `xl` breakpoint so there's no range where either mismatched
         navs double up or the tab clips real content (confirmed at
         1024px — the hero's last category chip — before this was raised
         from `lg`). -->

    <button
      type="button"
      class="fixed top-1/2 right-0 z-[60] hidden -translate-y-1/2 flex-col items-center gap-2.5 rounded-l-2xl bg-secondary py-[18px] px-[11px] text-white shadow-[-10px_12px_32px_-16px_rgba(19,78,108,0.5)] transition hover:bg-[#221F30] xl:flex"
      :aria-label="t('nav.language_switcher_label')"
      @click="toggleLocale"
    >
      <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span>
      <span class="text-[13px] font-bold tracking-wide whitespace-nowrap" style="writing-mode: vertical-rl; transform: rotate(180deg)">বাংলা · English</span>
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 0 20 15.3 15.3 0 0 1 0-20z"></path></svg>
    </button>

    <main class="flex-1">
      <slot />
    </main>

    <!-- Footer — brand + Product / Company / Legal link columns, then a
         copyright row. Stacks to one column on mobile. -->
    <footer class="bg-secondary px-6 pt-14 pb-7 text-white">
      <div class="mx-auto max-w-[1180px]">
        <div class="grid grid-cols-2 gap-x-6 gap-y-10 lg:grid-cols-[1.6fr_1fr_1fr_1fr]">
          <div class="col-span-2 max-w-xs lg:col-span-1">
            <NuxtLink :to="$localePath('/')" class="text-[18px] font-extrabold">{{ t('nav.site_name') }}</NuxtLink>
            <p class="mt-3 text-[13.5px] leading-relaxed text-white/58">{{ t('footer.tagline') }}</p>
            <div v-if="socialLinks.length" class="mt-4 flex flex-wrap gap-x-4 gap-y-2">
              <a
                v-for="link in socialLinks"
                :key="link.url"
                :href="link.url"
                target="_blank"
                rel="noopener me"
                class="text-[13px] font-semibold text-white/72 transition hover:text-white"
              >
                {{ link.label }}
              </a>
            </div>
          </div>

          <nav :aria-label="t('footer.product')">
            <h2 class="text-[12px] font-bold tracking-wider text-white/42 uppercase">{{ t('footer.product') }}</h2>
            <ul class="mt-4 flex flex-col gap-2.5 text-[13.5px]">
              <li><NuxtLink :to="$localePath('/problems')" class="text-white/72 transition hover:text-white">{{ t('nav.problems') }}</NuxtLink></li>
              <li><NuxtLink :to="$localePath('/solutions')" class="text-white/72 transition hover:text-white">{{ t('nav.solutions') }}</NuxtLink></li>
              <li><NuxtLink :to="$localePath('/builders')" class="text-white/72 transition hover:text-white">{{ t('nav.builders') }}</NuxtLink></li>
              <li><NuxtLink :to="$localePath('/categories')" class="text-white/72 transition hover:text-white">{{ t('nav.categories') }}</NuxtLink></li>
              <li><NuxtLink :to="$localePath('/problem-pulse')" class="text-white/72 transition hover:text-white">{{ t('pulse.title') }}</NuxtLink></li>
              <li><NuxtLink :to="$localePath('/problems/submit')" class="font-semibold text-white transition hover:text-white/80">{{ t('nav.submit_problem') }}</NuxtLink></li>
            </ul>
          </nav>

          <nav :aria-label="t('footer.company')">
            <h2 class="text-[12px] font-bold tracking-wider text-white/42 uppercase">{{ t('footer.company') }}</h2>
            <ul class="mt-4 flex flex-col gap-2.5 text-[13.5px]">
              <li><NuxtLink :to="$localePath('/how-it-works')" class="text-white/72 transition hover:text-white">{{ t('nav.how_it_works') }}</NuxtLink></li>
              <li><NuxtLink :to="$localePath('/faq')" class="text-white/72 transition hover:text-white">{{ t('nav.faq') }}</NuxtLink></li>
              <li v-for="page in companyCmsPages" :key="page.id">
                <NuxtLink :to="$localePath(`/pages/${page.slug}`)" class="text-white/72 transition hover:text-white">{{ displayPageTitle(page) }}</NuxtLink>
              </li>
            </ul>
          </nav>

          <nav v-if="legalCmsPages.length" :aria-label="t('footer.legal')">
            <h2 class="text-[12px] font-bold tracking-wider text-white/42 uppercase">{{ t('footer.legal') }}</h2>
            <ul class="mt-4 flex flex-col gap-2.5 text-[13.5px]">
              <li v-for="page in legalCmsPages" :key="page.id">
                <NuxtLink :to="$localePath(`/pages/${page.slug}`)" class="text-white/72 transition hover:text-white">{{ displayPageTitle(page) }}</NuxtLink>
              </li>
            </ul>
          </nav>
        </div>

        <div class="mt-12 flex flex-col items-center gap-3 border-t border-white/12 pt-6 text-center sm:flex-row sm:justify-between sm:text-left">
          <span class="text-[12.5px] text-white/42">{{ t('footer.copyright') }}</span>
          <div v-if="!authStore.user" class="flex gap-5 text-[13px]">
            <NuxtLink :to="$localePath('/login')" class="text-white/58 transition hover:text-white">{{ t('nav.login') }}</NuxtLink>
            <NuxtLink :to="$localePath('/register')" class="text-white/58 transition hover:text-white">{{ t('nav.register') }}</NuxtLink>
          </div>
        </div>
      </div>
    </footer>
  </div>
</template>
