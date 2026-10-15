<script setup>
import ProblemRow from '~/modules/problems/components/ProblemRow.vue'
import SolutionCard from '~/modules/solutions/components/SolutionCard.vue'
import ChallengeCard from '~/modules/can-you-solve-this/components/ChallengeCard.vue'
import WeeklyChallengeCard from '~/modules/weekly-challenge/components/WeeklyChallengeCard.vue'
import AppButton from '~/components/ui/AppButton.vue'
import Pill from '~/components/ui/Pill.vue'

const { t, locale } = useI18n()
const problemsStore = useProblemsStore()
const solutionsStore = useSolutionsStore()
const buildersStore = useBuildersStore()
const cmsStore = useCmsStore()
const commonStore = useCommonStore()
const pulseStore = usePulseStore()
const canYouSolveThisStore = useCanYouSolveThisStore()
const weeklyChallengeStore = useWeeklyChallengeStore()

// SSR-fetched so the homepage is present in the initial HTML — see
// docs/FRONTEND_ROUTES.md §6. Every number/name shown on this page comes
// from one of these real, already-public endpoints — none of it is
// invented. `buildersStore.fetchBuilders({ per_page: 3 })` doubles as
// both the hero's 3 avatar initials (`list`) and its real builder count
// (`meta.total`) in one request.
await Promise.all([
  problemsStore.fetchProblems({ per_page: 10 }),
  problemsStore.fetchFeaturedProblems({ per_page: 3 }),
  solutionsStore.fetchRecentSolutions({ per_page: 6 }),
  buildersStore.fetchBuilders({ per_page: 3 }),
  cmsStore.fetchFaqs(),
  commonStore.fetchCategories(),
  pulseStore.fetchPulse(),
  canYouSolveThisStore.fetchCurrent(),
  weeklyChallengeStore.fetchCurrent(),
])

// Can You Solve This? and Weekly Challenge share one homepage section —
// side-by-side when both are currently active, a single centered card
// when only one is. See docs/WEEKLY_CHALLENGE_DESIGN.md §1 for why these
// remain two separate backend features despite the shared presentation.
const hasBothChallenges = computed(() => !!canYouSolveThisStore.current && !!weeklyChallengeStore.current)

// This Week on Jogaar — a compact summary only, linking out to the full
// /problem-pulse page for the actual activity sections. See
// docs/PROBLEM_PULSE_DESIGN.md — deliberately not a redesign of the
// homepage, just four numbers + a link.
const pulseStatTiles = computed(() => [
  { key: 'new_problems', icon: 'problems', label: t('pulse.stat_new_problems'), value: pulseStore.summary?.new_problems ?? 0 },
  { key: 'new_validations', icon: 'validations', label: t('pulse.stat_new_validations'), value: pulseStore.summary?.new_validations ?? 0 },
  { key: 'new_builders', icon: 'builders', label: t('pulse.stat_new_builders'), value: pulseStore.summary?.new_builders ?? 0 },
  { key: 'new_solutions', icon: 'solutions', label: t('pulse.stat_new_solutions'), value: pulseStore.summary?.new_solutions ?? 0 },
])

// Featured problems first, then fill to 10 with the latest — no backend
// "most validated" sort exists yet (see SolutionService::listPublic()'s
// own note on the equivalent Solution-side gap), so this is the honest
// substitute: real curation (is_featured) first, real recency after it.
const topProblems = computed(() => {
  const seen = new Set()
  const merged = [...problemsStore.featuredList, ...problemsStore.list]
  const unique = []
  for (const p of merged) {
    if (seen.has(p.id)) continue
    seen.add(p.id)
    unique.push(p)
  }
  return unique.slice(0, 10)
})

function builderInitials(name) {
  return name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join('')
}

const avatarColors = ['#DC6B5A', 'var(--color-primary)', 'var(--color-secondary)']

const rootCategories = computed(() => commonStore.categories.filter((c) => !c.parent_id).slice(0, 4))

function categoryDisplayName(category) {
  return locale.value === 'bn' ? category.name_bn || category.name : category.name
}

function displayFaqQuestion(faq) {
  return locale.value === 'bn' ? faq.question_bn || faq.question : faq.question
}

function displayFaqAnswer(faq) {
  return locale.value === 'bn' ? faq.answer_bn || faq.answer : faq.answer
}

// Latest 4 only — a full "See all questions" link covers the rest, same
// "showing latest N of total" convention as everywhere else in this app.
const previewFaqs = computed(() => cmsStore.faqs.slice(0, 4))

useSeoMeta({
  title: t('home.title'),
  description: t('home.hero_subtitle'),
})

// A one-time entrance sequence for the hero, the one section always
// visible on first load (so a scroll-triggered reveal would never fire)
// — left column first, then the right column's stats staggered in after.
const heroLeftEl = ref(null)
const heroRightEl = ref(null)

onMounted(() => {
  const { $gsap } = useNuxtApp()
  if (!$gsap) return

  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return

  const tl = $gsap.timeline({ defaults: { ease: 'power2.out' } })

  if (heroLeftEl.value) {
    tl.from(Array.from(heroLeftEl.value.children), { opacity: 0, y: 24, duration: 0.6, stagger: 0.12 })
  }
  if (heroRightEl.value) {
    tl.from(Array.from(heroRightEl.value.children), { opacity: 0, y: 20, duration: 0.5, stagger: 0.1 }, '-=0.3')
  }
})
</script>

<template>
  <div>
    <!-- ============ HERO ============ -->
    <section id="top" class="hero-banner relative">
      <div class="hero-banner__gradient absolute -top-[140px] right-0 bottom-0 left-0 -z-10"></div>
      <div class="mx-auto max-w-[1180px] px-8 pt-[88px] pb-[110px]">
      <div class="flex flex-col items-center gap-12 lg:flex-row lg:items-center">
        <div ref="heroLeftEl" class="flex min-w-0 flex-1 flex-col gap-6 text-center lg:text-left">
          <h1 class="text-[40px] leading-[1.08] font-extrabold text-secondary sm:text-[48px] lg:text-[60px] lg:leading-[1.05]">{{ t('home.hero_title') }}</h1>
          <p class="mx-auto max-w-[460px] text-base leading-relaxed text-[#6B697A] lg:mx-0">{{ t('home.hero_subtitle') }}</p>

          <div class="mt-2.5 flex flex-wrap justify-center gap-3.5 lg:justify-start">
            <AppButton to="/problems" variant="dark">{{ t('home.cta_browse') }}</AppButton>
            <AppButton to="/how-it-works" variant="outline">{{ t('home.cta_learn_more') }}</AppButton>
          </div>
        </div>

        <div ref="heroRightEl" class="flex min-w-0 flex-1 flex-col gap-[22px]">
          <div v-if="buildersStore.list.length" class="flex items-center gap-4">
            <div class="flex">
              <div
                v-for="(builder, i) in buildersStore.list"
                :key="builder.id"
                class="flex h-[38px] w-[38px] items-center justify-center rounded-full border-[2.5px] text-[13px] font-bold text-white"
                style="border-color: #f6f6fa"
                :style="{ background: avatarColors[i % avatarColors.length], marginRight: i < buildersStore.list.length - 1 ? '-10px' : '0' }"
              >
                {{ builderInitials(builder.name) }}
              </div>
            </div>
            <p class="text-[14.5px] leading-tight font-semibold text-secondary">{{ buildersStore.meta?.total ?? 0 }}+ {{ t('home.builders_shipping') }}</p>
          </div>

          <div class="h-px bg-secondary/15"></div>

          <div class="flex gap-12">
            <div>
              <div class="text-[28px] font-extrabold text-secondary sm:text-[30px]">{{ problemsStore.meta?.total ?? 0 }}+</div>
              <div class="mt-1 max-w-[120px] text-[13.5px] font-medium text-secondary/75">{{ t('home.stat_problems') }}</div>
            </div>
            <div>
              <div class="text-[28px] font-extrabold text-secondary sm:text-[30px]">{{ solutionsStore.recentMeta?.total ?? 0 }}+</div>
              <div class="mt-1 max-w-[120px] text-[13.5px] font-medium text-secondary/75">{{ t('home.stat_solutions') }}</div>
            </div>
          </div>

          <div class="h-px bg-secondary/15"></div>

          <div v-if="rootCategories.length">
            <div class="mb-2.5 text-xs font-bold tracking-wide text-secondary/60 uppercase">{{ t('home.validated_across') }}</div>
            <div class="flex flex-wrap gap-2">
              <NuxtLink
                v-for="category in rootCategories"
                :key="category.id"
                :to="`/categories/${category.slug}`"
                class="inline-flex rounded-lg bg-white px-2.5 py-[5px] text-[11.5px] font-bold tracking-wide text-secondary uppercase shadow-[0_4px_14px_-6px_rgba(19,78,108,0.35)] transition hover:bg-secondary hover:text-white"
              >
                {{ categoryDisplayName(category) }}
              </NuxtLink>
            </div>
          </div>
        </div>
      </div>
      </div>
    </section>

    <!-- ============ HOW IT WORKS ============ -->
    <section id="how-it-works" class="bg-white px-8 py-24">
      <div class="mx-auto max-w-[1180px]">
        <div v-reveal class="flex flex-col items-center gap-4 text-center">
          <Pill>{{ t('home.how_it_works_eyebrow') }}</Pill>
          <h2 class="max-w-[620px] text-[28px] font-bold text-secondary sm:text-4xl">{{ t('home.how_it_works_heading') }}</h2>
          <p class="max-w-130 text-sm text-secondary/60">{{ t('home.how_it_works_subheading') }}</p>
        </div>

        <div v-reveal-stagger class="mt-12 grid items-stretch gap-5 md:grid-cols-3">
          <div class="flex min-h-[220px] flex-col justify-between gap-3.5 rounded-[20px] bg-gradient-to-br from-white to-[#E4F6F8] p-[30px] shadow-[0_18px_40px_-28px_rgba(19,78,108,0.25)]">
            <div>
              <h3 class="text-[19px] font-bold text-secondary">{{ t('home.step1_title') }}</h3>
              <p class="mt-2.5 text-sm leading-relaxed text-secondary/70">{{ t('home.step1_body') }}</p>
            </div>
            <span class="text-sm font-bold text-secondary/30">.01</span>
          </div>
          <div class="flex min-h-[220px] flex-col justify-between gap-3.5 rounded-[20px] bg-gradient-to-br from-[#BDEAF0] to-[#6FC9D6] p-[30px] shadow-[0_18px_40px_-28px_rgba(19,78,108,0.3)]">
            <div>
              <h3 class="text-[19px] font-bold text-secondary">{{ t('home.step2_title') }}</h3>
              <p class="mt-2.5 text-sm leading-relaxed text-secondary/75">{{ t('home.step2_body') }}</p>
            </div>
            <span class="text-sm font-bold text-secondary/40">.02</span>
          </div>
          <div class="flex min-h-[220px] flex-col justify-between gap-3.5 rounded-[20px] bg-gradient-to-br from-primary to-secondary p-[30px] text-white shadow-[0_18px_40px_-24px_rgba(19,78,108,0.45)]">
            <div>
              <h3 class="text-[19px] font-bold">{{ t('home.step3_title') }}</h3>
              <p class="mt-2.5 text-sm leading-relaxed text-white/80">{{ t('home.step3_body') }}</p>
            </div>
            <span class="text-sm font-bold text-white/50">.03</span>
          </div>
        </div>
      </div>
    </section>

    <!-- ============ FEATURED CHALLENGES (Can You Solve This? + Weekly Challenge) ============ -->
    <section v-if="canYouSolveThisStore.current || weeklyChallengeStore.current" class="bg-white px-8 py-20">
      <div class="mx-auto" :class="hasBothChallenges ? 'max-w-[1180px]' : 'max-w-[760px]'">
        <div v-reveal class="mb-10 flex flex-col items-center gap-4 text-center">
          <Pill>{{ t('home.featured_challenges_eyebrow') }}</Pill>
          <h2 class="max-w-[620px] text-[28px] font-bold text-secondary sm:text-4xl">{{ t('home.featured_challenges_heading') }}</h2>
        </div>

        <div v-reveal-stagger class="grid gap-6" :class="hasBothChallenges ? 'md:grid-cols-2' : ''">
          <ChallengeCard v-if="canYouSolveThisStore.current" :challenge="canYouSolveThisStore.current" />
          <WeeklyChallengeCard v-if="weeklyChallengeStore.current" :challenge="weeklyChallengeStore.current" />
        </div>
      </div>
    </section>

    <!-- ============ THIS WEEK ON JOGAAR (Problem Pulse summary) ============ -->
    <section class="relative overflow-hidden bg-secondary px-8 py-20">
      <!-- Decorative glow, purely background — same restrained "one subtle
           accent, not a busy pattern" approach as the hero gradient. -->
      <div class="pointer-events-none absolute top-0 left-1/2 h-[420px] w-[720px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-primary/25 blur-[120px]" aria-hidden="true"></div>

      <div class="relative mx-auto max-w-[1180px]">
        <div v-reveal class="flex flex-col items-center gap-4 text-center">
          <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-[7px] text-[13px] font-semibold text-primary">
            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
            {{ t('pulse.homepage_eyebrow') }}
          </span>
          <h2 class="max-w-[620px] text-[28px] font-bold text-white sm:text-4xl">{{ t('pulse.homepage_heading') }}</h2>
        </div>

        <div v-reveal-stagger class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-4">
          <div
            v-for="tile in pulseStatTiles"
            :key="tile.key"
            class="group rounded-2xl border border-white/10 bg-white/[0.06] p-5 text-center backdrop-blur-sm transition duration-300 hover:-translate-y-1 hover:border-primary/40 hover:bg-white/10"
          >
            <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-primary/20 text-primary transition group-hover:bg-primary group-hover:text-secondary">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <template v-if="tile.icon === 'problems'">
                  <circle cx="12" cy="12" r="9" />
                  <line x1="12" y1="8" x2="12" y2="16" />
                  <line x1="8" y1="12" x2="16" y2="12" />
                </template>
                <template v-else-if="tile.icon === 'validations'">
                  <polyline points="20 6 9 17 4 12" />
                </template>
                <template v-else-if="tile.icon === 'builders'">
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
            <div class="mt-3 text-[30px] font-extrabold text-white">{{ tile.value }}</div>
            <div class="mt-1 text-[13px] font-semibold text-white/60 uppercase tracking-wide">{{ tile.label }}</div>
          </div>
        </div>

        <div class="mt-9 flex justify-center">
          <AppButton to="/problem-pulse" variant="outline">{{ t('pulse.view_full_pulse') }}</AppButton>
        </div>
      </div>
    </section>

    <!-- ============ LATEST PROBLEMS (row list) ============ -->
    <section id="problems" class="px-8 py-24">
      <div class="mx-auto max-w-[1180px]">
        <div v-reveal class="mb-10 flex flex-col items-center gap-5 text-center sm:flex-row sm:flex-wrap sm:items-end sm:justify-between sm:text-left">
          <div>
            <Pill>{{ t('home.problems_eyebrow') }}</Pill>
            <h2 class="mt-4 text-[28px] font-bold text-secondary sm:text-[32px]">{{ t('home.latest_problems_heading') }}</h2>
          </div>
          <div class="hidden sm:block">
            <AppButton to="/problems" variant="outline">{{ t('home.view_all_problems') }}</AppButton>
          </div>
        </div>

        <p v-if="!topProblems.length" class="text-sm text-[#6B697A]">{{ t('home.no_problems_yet') }}</p>
        <div v-else v-reveal-stagger class="flex flex-col gap-3 lg:gap-1">
          <ProblemRow v-for="(problem, index) in topProblems" :key="problem.id" :problem="problem" :rank="index + 1" />
        </div>
      </div>
    </section>

    <!-- ============ RECENT SOLUTIONS ============ -->
    <section v-if="solutionsStore.recentList.length" id="solutions" class="bg-white px-8 py-24">
      <div class="mx-auto max-w-[1180px]">
        <div v-reveal class="mb-10 flex flex-col items-center gap-5 text-center sm:flex-row sm:flex-wrap sm:items-end sm:justify-between sm:text-left">
          <div>
            <Pill>{{ t('home.recent_solutions_eyebrow') }}</Pill>
            <h2 class="mt-4 text-[28px] font-bold text-secondary sm:text-[32px]">{{ t('home.recent_solutions_heading') }}</h2>
          </div>
          <div class="hidden sm:block">
            <AppButton to="/solutions" variant="outline">{{ t('home.view_all_solutions') }}</AppButton>
          </div>
        </div>

        <div v-reveal-stagger class="grid gap-5 md:grid-cols-3">
          <SolutionCard v-for="solution in solutionsStore.recentList" :key="solution.id" :solution="solution" />
        </div>
      </div>
    </section>

    <!-- ============ FAQ (two-column Q&A grid) ============ -->
    <section v-if="previewFaqs.length" id="faq" class="px-8 py-26">
      <div class="mx-auto max-w-[1180px]">
        <div v-reveal class="flex flex-col items-center gap-4 text-center">
          <Pill>{{ t('home.faq_eyebrow') }}</Pill>
          <h2 class="max-w-[620px] text-[28px] font-bold text-secondary sm:text-4xl">{{ t('home.faq_heading') }}</h2>
        </div>

        <dl v-reveal-stagger class="mx-auto mt-13 grid max-w-[900px] gap-x-14 gap-y-9 md:grid-cols-2">
          <div v-for="(faq, index) in previewFaqs" :key="faq.id">
            <dt class="flex items-start gap-2.5 text-[16.5px] font-bold text-secondary">
              <span class="mt-0.5 shrink-0 text-[13px] font-bold text-primary">{{ String(index + 1).padStart(2, '0') }}</span>
              {{ displayFaqQuestion(faq) }}
            </dt>
            <dd class="mt-2.5 text-[14.5px] leading-relaxed whitespace-pre-line text-[#6B697A]">{{ displayFaqAnswer(faq) }}</dd>
          </div>
        </dl>

        <div class="mt-8 text-center">
          <NuxtLink to="/faq" class="text-sm font-semibold text-secondary hover:underline">{{ t('home.faq_view_all') }} &rarr;</NuxtLink>
        </div>
      </div>
    </section>

    <!-- ============ FINAL CTA ============ -->
    <section class="bg-white px-8 py-24 text-center">
      <div v-reveal class="mx-auto max-w-[640px]">
        <h2 class="text-[28px] font-bold text-secondary sm:text-[34px]">{{ t('home.cta_heading') }}</h2>
        <p class="mt-4 text-[15.5px] leading-relaxed text-[#6B697A]">{{ t('home.cta_subtitle') }}</p>
        <div class="mt-7 flex justify-center">
          <AppButton to="/problems/submit" variant="dark" size="lg">{{ t('home.cta_submit') }}</AppButton>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
/* A slow, drifting gradient — meant to read as "barely moving" unless you
   look closely, not an obvious animated banner. 200% background-size lets
   background-position slide across a much larger canvas than the viewport,
   so the motion stays gentle even over a long duration. */
.hero-banner__gradient {
  background: linear-gradient(120deg, #eef9fb 0%, #bfe8ef 22%, #6fc6d6 45%, #bfe8ef 68%, #eef9fb 100%);
  background-size: 220% 220%;
  animation: hero-gradient-drift 22s ease-in-out infinite;
}

@keyframes hero-gradient-drift {
  0% {
    background-position: 0% 40%;
  }
  50% {
    background-position: 100% 60%;
  }
  100% {
    background-position: 0% 40%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .hero-banner__gradient {
    animation: none;
  }
}
</style>
