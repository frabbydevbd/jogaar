<script setup>
const { t, locale, locales, setLocale } = useI18n()
const authStore = useAuthStore()
const router = useRouter()

const menuOpen = ref(false)
const headerSearch = ref('')

function submitHeaderSearch() {
  router.push({ path: '/search', query: { q: headerSearch.value } })
}

async function logout() {
  menuOpen.value = false
  await authStore.logout()
  router.push('/')
}

function switchLocale(code) {
  setLocale(code)
}
</script>

<template>
  <div class="min-h-screen flex flex-col">
    <header class="border-b border-gray-200">
      <div class="max-w-4xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
        <NuxtLink to="/" class="font-semibold text-gray-900 shrink-0">{{ t('nav.site_name') }}</NuxtLink>

        <nav class="hidden sm:flex items-center gap-4 text-sm text-gray-700">
          <NuxtLink to="/problems" class="hover:text-emerald-700">{{ t('nav.problems') }}</NuxtLink>
          <NuxtLink to="/categories" class="hover:text-emerald-700">{{ t('nav.categories') }}</NuxtLink>
          <NuxtLink to="/builders" class="hover:text-emerald-700">{{ t('nav.builders') }}</NuxtLink>
          <NuxtLink to="/problems/submit" class="hover:text-emerald-700">{{ t('nav.submit_problem') }}</NuxtLink>
        </nav>

        <form class="hidden sm:block flex-1 max-w-xs" role="search" @submit.prevent="submitHeaderSearch">
          <label class="sr-only" for="header-search">{{ t('nav.search_label') }}</label>
          <input
            id="header-search"
            v-model="headerSearch"
            type="search"
            :placeholder="t('nav.search_label')"
            class="w-full border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
          />
        </form>

        <div class="flex items-center gap-3 text-sm">
          <div class="flex items-center gap-1" role="group" :aria-label="t('nav.language_switcher_label')">
            <button
              v-for="code in locales.map((l) => l.code)"
              :key="code"
              type="button"
              class="rounded px-1.5 py-0.5 uppercase"
              :class="locale === code ? 'bg-emerald-100 text-emerald-800 font-semibold' : 'text-gray-500 hover:text-gray-700'"
              :aria-pressed="locale === code"
              @click="switchLocale(code)"
            >
              {{ code }}
            </button>
          </div>

          <template v-if="!authStore.user">
            <NuxtLink to="/login" class="text-gray-700 hover:text-emerald-700">{{ t('nav.login') }}</NuxtLink>
            <NuxtLink
              to="/register"
              class="rounded-md bg-emerald-600 px-3 py-1.5 font-medium text-white hover:bg-emerald-700"
            >
              {{ t('nav.register') }}
            </NuxtLink>
          </template>

          <div v-else class="relative">
            <button
              type="button"
              class="flex items-center gap-1 text-gray-700 hover:text-emerald-700"
              :aria-expanded="menuOpen"
              aria-haspopup="true"
              @click="menuOpen = !menuOpen"
            >
              {{ authStore.user.name }}
            </button>

            <div
              v-if="menuOpen"
              class="absolute right-0 mt-2 w-44 rounded-md border border-gray-200 bg-white py-1 shadow-lg z-10"
            >
              <NuxtLink to="/profile" class="block px-3 py-1.5 hover:bg-gray-50" @click="menuOpen = false">
                {{ t('nav.profile') }}
              </NuxtLink>
              <NuxtLink to="/account/problems" class="block px-3 py-1.5 hover:bg-gray-50" @click="menuOpen = false">
                {{ t('nav.my_problems') }}
              </NuxtLink>
              <NuxtLink to="/account/solutions" class="block px-3 py-1.5 hover:bg-gray-50" @click="menuOpen = false">
                {{ t('nav.my_solutions') }}
              </NuxtLink>
              <button type="button" class="block w-full text-left px-3 py-1.5 hover:bg-gray-50" @click="logout">
                {{ t('nav.logout') }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <nav class="sm:hidden flex items-center gap-4 px-4 pb-3 text-sm text-gray-700">
        <NuxtLink to="/problems" class="hover:text-emerald-700">{{ t('nav.problems') }}</NuxtLink>
        <NuxtLink to="/categories" class="hover:text-emerald-700">{{ t('nav.categories') }}</NuxtLink>
        <NuxtLink to="/builders" class="hover:text-emerald-700">{{ t('nav.builders') }}</NuxtLink>
        <NuxtLink to="/problems/submit" class="hover:text-emerald-700">{{ t('nav.submit_problem') }}</NuxtLink>
      </nav>

      <form class="sm:hidden px-4 pb-3" role="search" @submit.prevent="submitHeaderSearch">
        <label class="sr-only" for="header-search-mobile">{{ t('nav.search_label') }}</label>
        <input
          id="header-search-mobile"
          v-model="headerSearch"
          type="search"
          :placeholder="t('nav.search_label')"
          class="w-full border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
        />
      </form>
    </header>

    <main class="flex-1">
      <slot />
    </main>

    <!-- Secondary/informational links — a footer, not the primary nav
         (Phase 5.17): those already carry Problems/Categories/Builders. -->
    <footer class="border-t border-gray-200 mt-8">
      <div class="max-w-4xl mx-auto px-4 py-6 flex flex-wrap gap-4 text-sm text-gray-600">
        <NuxtLink to="/how-it-works" class="hover:text-emerald-700">{{ t('nav.how_it_works') }}</NuxtLink>
        <NuxtLink to="/faq" class="hover:text-emerald-700">{{ t('nav.faq') }}</NuxtLink>
        <NuxtLink to="/pages/about" class="hover:text-emerald-700">{{ t('nav.about') }}</NuxtLink>
        <NuxtLink to="/pages/terms" class="hover:text-emerald-700">{{ t('nav.terms') }}</NuxtLink>
        <NuxtLink to="/pages/privacy" class="hover:text-emerald-700">{{ t('nav.privacy') }}</NuxtLink>
      </div>
    </footer>
  </div>
</template>
