<script setup>
import { canonicalPath } from '~/utils/seo'
import ProblemCard from '~/modules/problems/components/ProblemCard.vue'
import SolutionCard from '~/modules/solutions/components/SolutionCard.vue'
import EmptyState from '~/components/ui/EmptyState.vue'
import ShareButtons from '~/components/ui/ShareButtons.vue'
import { shareLinkLabel } from '~/utils/shareCard'

const { t } = useI18n()
const route = useRoute()
const config = useRuntimeConfig()
const pulseStore = usePulseStore()

// SSR-fetched — same convention as every other public list page, see
// docs/FRONTEND_ROUTES.md §6.
await pulseStore.fetchPulse()

// A small, tasteful accent palette — one hue per metric/section so the
// page reads as "colorful" rather than the previous all-teal monotone,
// while staying soft/pastel (never garish). Reused for both the stat
// tiles and their matching section heading dot below.
const accents = {
  new_problems: { bg: 'bg-primary/15', text: 'text-primary', dot: 'bg-primary' },
  new_validations: { bg: 'bg-[#E3F6EA]', text: 'text-[#1F9D55]', dot: 'bg-[#1F9D55]' },
  new_builders: { bg: 'bg-[#FDF3DC]', text: 'text-[#C98A12]', dot: 'bg-[#C98A12]' },
  new_solutions: { bg: 'bg-[#EDE9FE]', text: 'text-[#7C5CFC]', dot: 'bg-[#7C5CFC]' },
}

const statTiles = computed(() => [
  { key: 'new_problems', label: t('pulse.stat_new_problems'), value: pulseStore.summary?.new_problems ?? 0, ...accents.new_problems },
  { key: 'new_validations', label: t('pulse.stat_new_validations'), value: pulseStore.summary?.new_validations ?? 0, ...accents.new_validations },
  { key: 'new_builders', label: t('pulse.stat_new_builders'), value: pulseStore.summary?.new_builders ?? 0, ...accents.new_builders },
  { key: 'new_solutions', label: t('pulse.stat_new_solutions'), value: pulseStore.summary?.new_solutions ?? 0, ...accents.new_solutions },
])

// The backend's own branded card — see docs/SOCIAL_CARDS_DESIGN.md. Always
// available (Problem Pulse has no "empty" state the way a single-item
// challenge does).
const cardImageUrl = computed(() => `${config.public.apiBase}/social-cards/problem-pulse`)

// Content for the in-browser "Download Image" studio (ShareCardStudio).
const shareCard = computed(() => ({
  brand: t('nav.site_name'),
  eyebrow: t('pulse.title'),
  title: t('pulse.homepage_heading'),
  subtitle: pulseStore.period?.label || '',
  chips: [],
  stats: statTiles.value.map((tile) => ({ value: tile.value, label: tile.label })),
  cta: t('share.card.cta_pulse'),
  linkLabel: shareLinkLabel(`${config.public.siteUrl}${route.path}`),
}))

useSeoMeta({
  title: t('pulse.title'),
  description: t('pulse.meta_description'),
  ogTitle: t('pulse.title'),
  ogDescription: t('pulse.meta_description'),
  ogImage: () => cardImageUrl.value,
  ogType: 'website',
  ogUrl: () => `${config.public.siteUrl}${route.fullPath}`,
  twitterCard: 'summary_large_image',
  twitterTitle: t('pulse.title'),
  twitterDescription: t('pulse.meta_description'),
  twitterImage: () => cardImageUrl.value,
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${canonicalPath(route)}` }],
})
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <p v-if="pulseStore.errors.fetch" class="text-red-600" role="alert">{{ pulseStore.errors.fetch }}</p>

    <template v-else>
      <h1 class="sr-only">{{ t('pulse.title') }}</h1>

      <div v-if="pulseStore.summary" v-reveal-stagger class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div
          v-for="tile in statTiles"
          :key="tile.key"
          class="group rounded-2xl border border-[#E7E6F0] bg-white p-5 text-center transition duration-300 hover:-translate-y-1 hover:shadow-[0_20px_40px_-24px_rgba(19,78,108,0.3)]"
        >
          <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl transition" :class="tile.bg">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" :class="tile.text" aria-hidden="true">
              <template v-if="tile.key === 'new_problems'">
                <circle cx="12" cy="12" r="9" />
                <line x1="12" y1="8" x2="12" y2="16" />
                <line x1="8" y1="12" x2="16" y2="12" />
              </template>
              <template v-else-if="tile.key === 'new_validations'">
                <polyline points="20 6 9 17 4 12" />
              </template>
              <template v-else-if="tile.key === 'new_builders'">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="3.5" />
                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M15.5 3.13a4 4 0 0 1 0 7.75" />
              </template>
              <template v-else>
                <path d="M9 18h6" />
                <path d="M10 22h4" />
                <path d="M12 2a7 7 0 0 0-4 12.65c.46.4.75.98.75 1.6V17h6.5v-.75c0-.62.29-1.2.75-1.6A7 7 0 0 0 12 2z" />
              </template>
            </svg>
          </div>
          <div class="mt-3 text-[30px] font-extrabold text-secondary">{{ tile.value }}</div>
          <div class="mt-1 text-[13px] font-semibold text-secondary/60 uppercase tracking-wide">{{ tile.label }}</div>
        </div>
      </div>

      <div class="mt-6 flex justify-center">
        <ShareButtons
          :url="`${config.public.siteUrl}${route.fullPath}`"
          :title="t('pulse.title')"
          card-type="problem_pulse"
          :image-url="cardImageUrl"
          :card="shareCard"
        />
      </div>

      <!-- ============ NEW PROBLEMS ============ -->
      <section class="mt-16">
        <h2 v-reveal class="flex items-center gap-2.5 text-xl font-bold text-secondary">
          <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="accents.new_problems.dot" aria-hidden="true"></span>
          {{ t('pulse.section_new_problems') }}
        </h2>

        <EmptyState
          v-if="!pulseStore.loading.fetch && !pulseStore.sections?.new_problems?.length"
          :text="t('pulse.none_new_problems')"
          class="mt-4"
        />
        <div v-else v-reveal-stagger class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <ProblemCard v-for="problem in pulseStore.sections?.new_problems" :key="problem.id" :problem="problem" />
        </div>
      </section>

      <!-- ============ RECENTLY VALIDATED ============ -->
      <section class="mt-16">
        <h2 v-reveal class="flex items-center gap-2.5 text-xl font-bold text-secondary">
          <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="accents.new_validations.dot" aria-hidden="true"></span>
          {{ t('pulse.section_recently_validated') }}
        </h2>

        <EmptyState
          v-if="!pulseStore.loading.fetch && !pulseStore.sections?.recently_validated?.length"
          :text="t('pulse.none_recently_validated')"
          class="mt-4"
        />
        <div v-else v-reveal-stagger class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <ProblemCard
            v-for="problem in pulseStore.sections?.recently_validated"
            :key="problem.id"
            :problem="problem"
            :badge="t('pulse.validation_count', { count: problem.recent_validation_count })"
          />
        </div>
      </section>

      <!-- ============ BUILDERS WORKING ============ -->
      <section class="mt-16">
        <h2 v-reveal class="flex items-center gap-2.5 text-xl font-bold text-secondary">
          <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="accents.new_builders.dot" aria-hidden="true"></span>
          {{ t('pulse.section_builders_working') }}
        </h2>

        <EmptyState
          v-if="!pulseStore.loading.fetch && !pulseStore.sections?.builders_working?.length"
          :text="t('pulse.none_builders_working')"
          class="mt-4"
        />
        <div v-else v-reveal-stagger class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <ProblemCard
            v-for="problem in pulseStore.sections?.builders_working"
            :key="problem.id"
            :problem="problem"
            :badge="t('pulse.builder_count', { count: problem.recent_builder_count })"
          />
        </div>
      </section>

      <!-- ============ RECENT SOLUTIONS ============ -->
      <section class="mt-16">
        <h2 v-reveal class="flex items-center gap-2.5 text-xl font-bold text-secondary">
          <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="accents.new_solutions.dot" aria-hidden="true"></span>
          {{ t('pulse.section_recent_solutions') }}
        </h2>

        <EmptyState
          v-if="!pulseStore.loading.fetch && !pulseStore.sections?.recent_solutions?.length"
          :text="t('pulse.none_recent_solutions')"
          class="mt-4"
        />
        <div v-else v-reveal-stagger class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
          <SolutionCard v-for="solution in pulseStore.sections?.recent_solutions" :key="solution.id" :solution="solution" />
        </div>
      </section>
    </template>
  </div>
</template>
