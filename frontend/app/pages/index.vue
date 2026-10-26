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
const hasAnyChallenge = computed(() => !!canYouSolveThisStore.current || !!weeklyChallengeStore.current)

// "What do you get by sharing your problem?" — see the section's comment.
const benefitItems = computed(() => [
  { key: 1, icon: 'free', title: t('home.benefits_1_title'), body: t('home.benefits_1_body') },
  { key: 2, icon: 'people', title: t('home.benefits_2_title'), body: t('home.benefits_2_body') },
  { key: 3, icon: 'build', title: t('home.benefits_3_title'), body: t('home.benefits_3_body') },
  { key: 4, icon: 'notify', title: t('home.benefits_4_title'), body: t('home.benefits_4_body') },
])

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
    <!-- Full-screen hero: fills the viewport below the sticky header
         (56px tall, 52px on mobile) and centres its content vertically.
         Same px-6 + max-w-[1180px] container as the header and footer so
         every edge lines up. -->
    <section id="top" class="hero-banner relative flex min-h-[calc(100svh-52px)] items-center px-6 sm:min-h-[calc(100svh-56px)]">
      <div class="hero-banner__gradient absolute -top-[140px] right-0 bottom-0 left-0 -z-10"></div>
      <div class="mx-auto w-full max-w-[1180px] pt-12 pb-8 sm:py-14 lg:py-16">
      <!-- Centred layout: headline block, then a "proof bar" (builders +
           real counts) and the category row beneath it. -->
      <div class="flex flex-col items-center gap-8 text-center sm:gap-10 lg:gap-12">
        <div ref="heroLeftEl" class="flex max-w-[1000px] flex-col items-center gap-5 sm:gap-6 lg:gap-7">
          <h1 class="text-[42px] leading-[1.1] font-extrabold tracking-tight text-secondary sm:text-[56px] lg:text-[68px] lg:leading-[1.06] xl:text-[80px]">{{ t('home.hero_title') }}</h1>
          <p class="mx-auto max-w-[640px] text-[17px] leading-relaxed text-secondary/75 sm:text-lg lg:text-[20px]">{{ t('home.hero_subtitle') }}</p>

          <div class="mt-2.5 flex flex-wrap justify-center gap-3.5">
            <AppButton :to="$localePath('/problems')" variant="dark" size="lg">{{ t('home.cta_browse') }}</AppButton>
            <AppButton :to="$localePath('/how-it-works')" variant="outline" size="lg">{{ t('home.cta_learn_more') }}</AppButton>
          </div>
        </div>

        <div ref="heroRightEl" class="flex w-full flex-col items-center gap-5 sm:gap-6">
          <div class="flex w-full flex-col items-center gap-4 rounded-[24px] bg-white/50 px-5 py-5 shadow-[0_18px_40px_-28px_rgba(19,78,108,0.35)] ring-1 ring-white/70 backdrop-blur-sm sm:w-auto sm:flex-row sm:gap-0 sm:divide-x sm:divide-secondary/15 sm:px-2 sm:py-4">
            <div v-if="buildersStore.list.length" class="flex items-center gap-3.5 sm:px-7">
              <div class="flex">
                <div
                  v-for="(builder, i) in buildersStore.list"
                  :key="builder.id"
                  class="flex h-[42px] w-[42px] items-center justify-center rounded-full border-[2.5px] text-[14px] font-bold text-white lg:h-[48px] lg:w-[48px] lg:text-[15px]"
                  style="border-color: #f6f6fa"
                  :style="{ background: avatarColors[i % avatarColors.length], marginRight: i < buildersStore.list.length - 1 ? '-10px' : '0' }"
                >
                  {{ builderInitials(builder.name) }}
                </div>
              </div>
              <p class="max-w-[190px] text-left text-[15px] leading-snug font-semibold text-secondary lg:text-[16px]">{{ buildersStore.meta?.total ?? 0 }}+ {{ t('home.builders_shipping') }}</p>
            </div>

            <div class="flex gap-10 sm:gap-0 sm:divide-x sm:divide-secondary/15">
              <div class="sm:px-7">
                <div class="text-[38px] leading-none font-extrabold text-secondary sm:text-[42px] lg:text-[48px]">{{ problemsStore.meta?.total ?? 0 }}+</div>
                <div class="mx-auto mt-2 max-w-[150px] text-[14px] leading-snug font-medium text-secondary/75 lg:text-[15px]">{{ t('home.stat_problems') }}</div>
              </div>
              <div class="sm:px-7">
                <div class="text-[38px] leading-none font-extrabold text-secondary sm:text-[42px] lg:text-[48px]">{{ solutionsStore.recentMeta?.total ?? 0 }}+</div>
                <div class="mx-auto mt-2 max-w-[150px] text-[14px] leading-snug font-medium text-secondary/75 lg:text-[15px]">{{ t('home.stat_solutions') }}</div>
              </div>
            </div>
          </div>

          <div v-if="rootCategories.length" class="flex flex-wrap items-center justify-center gap-2">
            <span class="w-full text-[12.5px] font-bold tracking-wide text-secondary/60 uppercase sm:mr-1 sm:w-auto lg:text-[13px]">{{ t('home.validated_across') }}</span>
            <NuxtLink
              v-for="category in rootCategories"
              :key="category.id"
              :to="$localePath(`/categories/${category.slug}`)"
              class="inline-flex rounded-lg bg-white px-2.5 py-[5px] text-[11.5px] font-bold tracking-wide text-secondary uppercase shadow-[0_4px_14px_-6px_rgba(19,78,108,0.35)] transition hover:bg-secondary hover:text-white"
            >
              {{ categoryDisplayName(category) }}
            </NuxtLink>
          </div>
        </div>
      </div>
      </div>
    </section>

    <!-- Everything below the hero: same content as before, laid out as
         split headers, a bento row and side-by-side blocks so the page
         reads compact instead of one tall centred section after another. -->

    <!-- ============ FOR PEOPLE WITH A PROBLEM (what a submitter gets) ============
         The hero speaks to builders; this answers the shopkeeper's "what's
         in it for me?" — only promises the product actually keeps. -->
    <section id="why-share" class="px-6 py-14 lg:py-16">
      <div class="mx-auto grid max-w-[1180px] items-start gap-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-14">
        <div v-reveal class="flex flex-col items-start gap-4 lg:sticky lg:top-24">
          <Pill>{{ t('home.benefits_eyebrow') }}</Pill>
          <h2 class="text-[28px] leading-tight font-bold text-secondary sm:text-[34px]">{{ t('home.benefits_heading') }}</h2>
          <p class="max-w-[440px] text-sm leading-relaxed text-secondary/65">{{ t('home.benefits_subheading') }}</p>
          <div class="mt-2 flex flex-wrap items-center gap-x-5 gap-y-3">
            <AppButton :to="$localePath('/problems/submit')" variant="dark">{{ t('home.benefits_cta') }}</AppButton>
            <NuxtLink :to="$localePath('/problems')" class="text-sm font-semibold text-secondary hover:underline">{{ t('home.benefits_secondary') }} &rarr;</NuxtLink>
          </div>
        </div>

        <div>
          <ul v-reveal-stagger class="grid gap-3 sm:grid-cols-2">
            <li v-for="item in benefitItems" :key="item.key" class="flex gap-4 rounded-[18px] border border-[#E7E6F0] bg-white p-5">
              <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/15 text-secondary" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                  <template v-if="item.icon === 'free'"><path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" /></template>
                  <template v-else-if="item.icon === 'people'"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="3.5" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M15.5 3.13a4 4 0 0 1 0 7.75" /></template>
                  <template v-else-if="item.icon === 'build'"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94Z" /></template>
                  <template v-else><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" /><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" /></template>
                </svg>
              </span>
              <div>
                <h3 class="text-[16px] font-bold text-secondary">{{ item.title }}</h3>
                <p class="mt-1 text-sm leading-relaxed text-secondary/70">{{ item.body }}</p>
              </div>
            </li>
          </ul>
          <p class="mt-4 text-xs leading-relaxed text-secondary/55">{{ t('home.benefits_honest_note') }}</p>
        </div>
      </div>
    </section>

    <!-- ============ HOW IT WORKS (heading left, steps right) ============ -->
    <section id="how-it-works" class="bg-white px-6 py-14 lg:py-16">
      <div class="mx-auto grid max-w-[1180px] items-center gap-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-14">
        <div v-reveal class="flex flex-col items-start gap-4">
          <Pill>{{ t('home.how_it_works_eyebrow') }}</Pill>
          <h2 class="text-[28px] leading-tight font-bold text-secondary sm:text-[34px]">{{ t('home.how_it_works_heading') }}</h2>
          <p class="max-w-[440px] text-sm leading-relaxed text-secondary/60">{{ t('home.how_it_works_subheading') }}</p>
        </div>

        <ol v-reveal-stagger class="flex flex-col gap-3">
          <li class="flex gap-4 rounded-[18px] bg-gradient-to-br from-white to-[#E4F6F8] p-5 shadow-[0_18px_40px_-28px_rgba(19,78,108,0.25)] ring-1 ring-[#E7E6F0]">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-sm font-extrabold text-secondary shadow-sm">01</span>
            <div>
              <h3 class="text-[17px] font-bold text-secondary">{{ t('home.step1_title') }}</h3>
              <p class="mt-1 text-sm leading-relaxed text-secondary/70">{{ t('home.step1_body') }}</p>
            </div>
          </li>
          <li class="flex gap-4 rounded-[18px] bg-gradient-to-br from-[#BDEAF0] to-[#6FC9D6] p-5 shadow-[0_18px_40px_-28px_rgba(19,78,108,0.3)]">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/70 text-sm font-extrabold text-secondary">02</span>
            <div>
              <h3 class="text-[17px] font-bold text-secondary">{{ t('home.step2_title') }}</h3>
              <p class="mt-1 text-sm leading-relaxed text-secondary/75">{{ t('home.step2_body') }}</p>
            </div>
          </li>
          <li class="flex gap-4 rounded-[18px] bg-gradient-to-br from-primary to-secondary p-5 text-white shadow-[0_18px_40px_-24px_rgba(19,78,108,0.45)]">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-sm font-extrabold">03</span>
            <div>
              <h3 class="text-[17px] font-bold">{{ t('home.step3_title') }}</h3>
              <p class="mt-1 text-sm leading-relaxed text-white/80">{{ t('home.step3_body') }}</p>
            </div>
          </li>
        </ol>
      </div>
    </section>

    <!-- ============ BENTO: Featured challenges + This Week on Jogaar ============ -->
    <section class="px-6 py-14 lg:py-16">
      <div class="mx-auto max-w-[1180px]">
        <div v-if="hasAnyChallenge" v-reveal class="mb-7 flex flex-col items-start gap-3">
          <Pill>{{ t('home.featured_challenges_eyebrow') }}</Pill>
          <h2 class="text-[26px] font-bold text-secondary sm:text-[32px]">{{ t('home.featured_challenges_heading') }}</h2>
        </div>

        <div class="grid items-start gap-5 lg:grid-cols-3">
          <div v-if="hasAnyChallenge" v-reveal-stagger class="grid gap-5 lg:col-span-2">
            <ChallengeCard v-if="canYouSolveThisStore.current" :challenge="canYouSolveThisStore.current" />
            <WeeklyChallengeCard v-if="weeklyChallengeStore.current" :challenge="weeklyChallengeStore.current" />
          </div>

          <!-- Problem Pulse summary as a dark side card (full width when
               there is no challenge to sit beside). -->
          <aside
            v-reveal
            class="relative overflow-hidden rounded-[20px] bg-secondary p-6 sm:p-7 lg:sticky lg:top-24"
            :class="hasAnyChallenge ? '' : 'lg:col-span-3'"
          >
            <div class="pointer-events-none absolute -top-24 -right-16 h-[260px] w-[260px] rounded-full bg-primary/30 blur-[90px]" aria-hidden="true"></div>

            <div class="relative">
              <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-[6px] text-[12.5px] font-semibold text-primary">
                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                {{ t('pulse.homepage_eyebrow') }}
              </span>
              <h2 class="mt-3.5 text-[19px] leading-snug font-bold text-white sm:text-[21px]">{{ t('pulse.homepage_heading') }}</h2>

              <div class="mt-5 grid grid-cols-2 gap-3" :class="hasAnyChallenge ? '' : 'sm:grid-cols-4'">
                <div
                  v-for="tile in pulseStatTiles"
                  :key="tile.key"
                  class="group rounded-2xl border border-white/10 bg-white/[0.06] p-4 transition duration-300 hover:border-primary/40 hover:bg-white/10"
                >
                  <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary/20 text-primary transition group-hover:bg-primary group-hover:text-secondary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
                  <div class="mt-2.5 text-[26px] leading-none font-extrabold text-white">{{ tile.value }}</div>
                  <div class="mt-1.5 text-[11.5px] font-semibold tracking-wide text-white/60 uppercase">{{ tile.label }}</div>
                </div>
              </div>

              <div class="mt-6">
                <AppButton :to="$localePath('/problem-pulse')" variant="outline">{{ t('pulse.view_full_pulse') }}</AppButton>
              </div>
            </div>
          </aside>
        </div>
      </div>
    </section>

    <!-- ============ LATEST PROBLEMS (header + list in one panel) ============ -->
    <section id="problems" class="bg-white px-6 py-14 lg:py-16">
      <div class="mx-auto max-w-[1180px]">
        <div v-reveal class="overflow-hidden rounded-[24px] border border-[#E7E6F0] bg-[#F7F7FB]">
          <div class="flex flex-col items-start gap-4 border-b border-[#E7E6F0] bg-white px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
            <div class="flex flex-col items-start gap-2.5">
              <Pill>{{ t('home.problems_eyebrow') }}</Pill>
              <h2 class="text-[24px] font-bold text-secondary sm:text-[28px]">{{ t('home.latest_problems_heading') }}</h2>
            </div>
            <AppButton :to="$localePath('/problems')" variant="outline">{{ t('home.view_all_problems') }}</AppButton>
          </div>

          <div class="p-3 sm:p-4">
            <p v-if="!topProblems.length" class="p-3 text-sm text-[#6B697A]">{{ t('home.no_problems_yet') }}</p>
            <div v-else v-reveal-stagger class="grid gap-2.5 sm:grid-cols-2 lg:flex lg:flex-col lg:gap-0.5">
              <ProblemRow v-for="(problem, index) in topProblems" :key="problem.id" :problem="problem" :rank="index + 1" />
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ============ RECENT SOLUTIONS (header left, cards right) ============ -->
    <section v-if="solutionsStore.recentList.length" id="solutions" class="px-6 py-14 lg:py-16">
      <div class="mx-auto grid max-w-[1180px] gap-7 lg:grid-cols-[minmax(0,1fr)_minmax(0,3fr)] lg:gap-10">
        <div v-reveal class="flex flex-col items-start gap-4 lg:sticky lg:top-24 lg:self-start">
          <Pill>{{ t('home.recent_solutions_eyebrow') }}</Pill>
          <h2 class="text-[26px] leading-tight font-bold text-secondary sm:text-[30px]">{{ t('home.recent_solutions_heading') }}</h2>
          <AppButton :to="$localePath('/solutions')" variant="outline">{{ t('home.view_all_solutions') }}</AppButton>
        </div>

        <!-- A swipeable row on mobile; a 2- then 3-column grid above that. -->
        <div v-reveal-stagger class="-mx-6 flex snap-x snap-mandatory gap-4 overflow-x-auto px-6 pb-2 sm:mx-0 sm:grid sm:grid-cols-2 sm:overflow-visible sm:px-0 sm:pb-0 xl:grid-cols-3">
          <div v-for="solution in solutionsStore.recentList" :key="solution.id" class="w-[82%] shrink-0 snap-center sm:w-auto">
            <SolutionCard :solution="solution" class="h-full" />
          </div>
        </div>
      </div>
    </section>

    <!-- ============ FAQ (heading left, Q&A grid right) ============ -->
    <section v-if="previewFaqs.length" id="faq" class="bg-white px-6 py-14 lg:py-16">
      <div class="mx-auto grid max-w-[1180px] gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] lg:gap-14">
        <div v-reveal class="flex flex-col items-start gap-4">
          <Pill>{{ t('home.faq_eyebrow') }}</Pill>
          <h2 class="text-[26px] leading-tight font-bold text-secondary sm:text-[30px]">{{ t('home.faq_heading') }}</h2>
          <NuxtLink :to="$localePath('/faq')" class="text-sm font-semibold text-secondary hover:underline">{{ t('home.faq_view_all') }} &rarr;</NuxtLink>
        </div>

        <dl v-reveal-stagger class="grid gap-3 md:grid-cols-2">
          <div v-for="(faq, index) in previewFaqs" :key="faq.id" class="rounded-[18px] border border-[#E7E6F0] bg-[#FAFAFC] p-5">
            <dt class="flex items-start gap-2.5 text-[15.5px] font-bold text-secondary">
              <span class="mt-0.5 shrink-0 text-[13px] font-bold text-primary">{{ String(index + 1).padStart(2, '0') }}</span>
              {{ displayFaqQuestion(faq) }}
            </dt>
            <dd class="mt-2 text-[14px] leading-relaxed whitespace-pre-line text-[#6B697A]">{{ displayFaqAnswer(faq) }}</dd>
          </div>
        </dl>
      </div>
    </section>

    <!-- ============ FINAL CTA (a single banner card) ============ -->
    <section class="px-6 py-12 lg:py-14">
      <div v-reveal class="relative mx-auto flex max-w-[1180px] flex-col items-start gap-6 overflow-hidden rounded-[24px] bg-gradient-to-br from-primary to-secondary px-6 py-9 sm:px-10 lg:flex-row lg:items-center lg:justify-between">
        <div class="pointer-events-none absolute -bottom-24 -left-10 h-[240px] w-[240px] rounded-full bg-white/15 blur-[80px]" aria-hidden="true"></div>
        <div class="relative max-w-[640px]">
          <h2 class="text-[24px] leading-tight font-bold text-white sm:text-[30px]">{{ t('home.cta_heading') }}</h2>
          <p class="mt-3 text-[15px] leading-relaxed text-white/80">{{ t('home.cta_subtitle') }}</p>
        </div>
        <div class="relative shrink-0">
          <AppButton :to="$localePath('/problems/submit')" variant="outline" size="lg">{{ t('home.cta_submit') }}</AppButton>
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
