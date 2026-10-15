<script setup>
import AppButton from '~/components/ui/AppButton.vue'

const { t, locale, locales, setLocale } = useI18n()
const authStore = useAuthStore()
const router = useRouter()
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

// "how-it-works" already has its own dedicated nav/footer link above (a
// fixed route, not /pages/{slug}) — list every OTHER published CMS page
// here instead of duplicating it.
const otherCmsPages = computed(() => cmsStore.pages.filter((page) => page.slug !== 'how-it-works'))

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
  router.push('/')
}

function toggleLocale() {
  setLocale(locale.value === 'bn' ? 'en' : 'bn')
}
</script>

<template>
  <div class="flex min-h-screen flex-col">
    <!-- Floating pill navbar — Design canvas "Jogaar Homepage Redesign",
         Main.dc.html `.navbar-shell`/`.navbar`. -->
    <div class="sticky top-[18px] z-40 px-6">
      <header ref="navbarEl" class="mx-auto flex max-w-[1180px] flex-nowrap items-center justify-between gap-2 rounded-full bg-white py-2 pr-2 pl-4 shadow-[0_18px_40px_-22px_rgba(19,78,108,0.22),0_2px_8px_-2px_rgba(19,78,108,0.06)] sm:gap-5 sm:pl-[22px]">
        <NuxtLink to="/" class="flex min-w-0 shrink items-center gap-2.5">
          <span class="truncate text-base font-extrabold text-secondary sm:text-lg">{{ t('nav.site_name') }}</span>
        </NuxtLink>

        <nav class="hidden items-center gap-7 text-[14.5px] font-medium text-[#4B4A57] xl:flex">
          <NuxtLink to="/problems" class="transition hover:text-secondary">{{ t('nav.problems') }}</NuxtLink>
          <NuxtLink to="/solutions" class="transition hover:text-secondary">{{ t('nav.solutions') }}</NuxtLink>
          <NuxtLink to="/builders" class="transition hover:text-secondary">{{ t('nav.builders') }}</NuxtLink>
        </nav>

        <div class="flex shrink-0 items-center gap-2">
          <!-- Desktop-only labeled CTA for guests — below `xl` this moves
               inside the hamburger dropdown instead (see below), rather
               than shrinking to an icon-only button that then sat next to
               an orphaned, separately-centered language line (a real
               report: the language toggle had no good home at this
               width). -->
          <div v-if="!authStore.user" class="hidden xl:block">
            <AppButton to="/problems/submit" variant="dark">{{ t('nav.submit_problem') }}</AppButton>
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
              <NuxtLink to="/problems" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="mobileMenuOpen = false">{{ t('nav.problems') }}</NuxtLink>
              <NuxtLink to="/solutions" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="mobileMenuOpen = false">{{ t('nav.solutions') }}</NuxtLink>
              <NuxtLink to="/builders" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="mobileMenuOpen = false">{{ t('nav.builders') }}</NuxtLink>
              <NuxtLink
                v-if="!authStore.user"
                to="/problems/submit"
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
              <NuxtLink to="/profile" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="menuOpen = false">{{ t('nav.profile') }}</NuxtLink>
              <NuxtLink to="/problems/submit" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="menuOpen = false">{{ t('nav.submit_problem') }}</NuxtLink>
              <NuxtLink to="/account/problems" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="menuOpen = false">{{ t('nav.my_problems') }}</NuxtLink>
              <NuxtLink to="/account/solutions" class="block px-4 py-2 text-gray-700 hover:bg-gray-50" @click="menuOpen = false">{{ t('nav.my_solutions') }}</NuxtLink>
              <NuxtLink to="/account/notifications" class="flex items-center justify-between px-4 py-2 text-gray-700 hover:bg-gray-50" @click="menuOpen = false">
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

    <!-- Footer — Main.dc.html's single centered row, not a 3-column
         link-sitemap footer. -->
    <footer class="bg-secondary px-6 pt-12 pb-6.5 text-white">
      <div class="mx-auto flex max-w-[1180px] flex-col items-center gap-5 text-center sm:flex-row sm:flex-wrap sm:justify-between sm:text-left">
        <div class="flex items-center gap-2.5">
          <span class="text-[16.5px] font-extrabold">{{ t('nav.site_name') }}</span>
        </div>
        <div class="flex flex-wrap justify-center gap-x-6 gap-y-2">
          <NuxtLink to="/how-it-works" class="text-[13.5px] text-white/58 transition hover:text-white">{{ t('nav.how_it_works') }}</NuxtLink>
          <NuxtLink to="/faq" class="text-[13.5px] text-white/58 transition hover:text-white">{{ t('nav.faq') }}</NuxtLink>
          <NuxtLink
            v-for="page in otherCmsPages"
            :key="page.id"
            :to="`/pages/${page.slug}`"
            class="text-[13.5px] text-white/58 transition hover:text-white"
          >
            {{ displayPageTitle(page) }}
          </NuxtLink>
          <template v-if="!authStore.user">
            <NuxtLink to="/login" class="text-[13.5px] text-white/58 transition hover:text-white">{{ t('nav.login') }}</NuxtLink>
            <NuxtLink to="/register" class="text-[13.5px] text-white/58 transition hover:text-white">{{ t('nav.register') }}</NuxtLink>
          </template>
        </div>
        <span class="text-[12.5px] text-white/42">{{ t('footer.copyright') }}</span>
      </div>
    </footer>
  </div>
</template>
