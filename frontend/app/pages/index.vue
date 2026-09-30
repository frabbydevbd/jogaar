<script setup>
import ProblemCard from '~/modules/problems/components/ProblemCard.vue'

const { t } = useI18n()
const problemsStore = useProblemsStore()

// SSR-fetched so the homepage is present in the initial HTML — see
// docs/FRONTEND_ROUTES.md §6 (public content pages render server-side).
// The existing GET /problems endpoint's own default sort (published_at
// desc) already gives "latest first" — no new API, no new params.
await Promise.all([
  problemsStore.fetchProblems({ per_page: 3 }),
  problemsStore.fetchFeaturedProblems({ per_page: 3 }),
])

useSeoMeta({
  title: t('home.title'),
  description: t('home.hero_subtitle'),
})
</script>

<template>
  <div>
    <section class="bg-emerald-50 px-4 py-16 text-center">
      <div class="max-w-2xl mx-auto">
        <h1 class="text-3xl font-semibold text-gray-900">{{ t('home.hero_title') }}</h1>
        <p class="mt-3 text-gray-600">{{ t('home.hero_subtitle') }}</p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
          <NuxtLink
            to="/problems"
            class="rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
          >
            {{ t('home.cta_browse') }}
          </NuxtLink>
          <NuxtLink
            to="/problems/submit"
            class="rounded-md border border-gray-300 px-5 py-2 font-semibold text-gray-700 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
          >
            {{ t('home.cta_submit') }}
          </NuxtLink>
        </div>
      </div>
    </section>

    <!-- Homepage curation — see docs/PROBLEM_DOMAIN_DESIGN.md. No
         empty-state placeholder: if nothing is featured yet, this section
         simply doesn't render, same as any other optional homepage block. -->
    <section v-if="problemsStore.featuredList.length" class="max-w-2xl mx-auto px-4 pt-10">
      <h2 class="text-xl font-semibold mb-4">{{ t('home.featured_problems_title') }}</h2>

      <div class="flex flex-col gap-3">
        <ProblemCard v-for="problem in problemsStore.featuredList" :key="problem.id" :problem="problem" />
      </div>
    </section>

    <section class="max-w-2xl mx-auto px-4 py-10">
      <h2 class="text-xl font-semibold mb-4">{{ t('home.latest_problems_title') }}</h2>

      <p v-if="!problemsStore.list.length" class="text-sm text-gray-600">{{ t('home.no_problems_yet') }}</p>

      <div v-else class="flex flex-col gap-3">
        <ProblemCard v-for="problem in problemsStore.list" :key="problem.id" :problem="problem" />
      </div>
    </section>
  </div>
</template>
