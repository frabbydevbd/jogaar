<script setup>
import BuilderCommitment from '~/modules/problems/components/BuilderCommitment.vue'
import ShareButtons from '~/components/ui/ShareButtons.vue'
import { shareLinkLabel } from '~/utils/shareCard'

const { t, locale } = useI18n()
const config = useRuntimeConfig()

const props = defineProps({
  challenge: { type: Object, required: true },
})

const localePath = useLocalePath()
const shareUrl = computed(() => `${config.public.siteUrl}${localePath('/weekly-challenge')}`)
const cardImageUrl = computed(() => `${config.public.apiBase}/social-cards/weekly-challenge`)

const displayTitle = computed(() => (locale.value === 'bn' ? props.challenge.title_bn || props.challenge.title : props.challenge.title))
const displayDescription = computed(() => (locale.value === 'bn' ? props.challenge.description_bn || props.challenge.description : props.challenge.description))

const problem = computed(() => props.challenge.problem)

// Same inline toLocaleDateString pattern as SolutionCard.vue/ChallengeCard's
// siblings — no shared date helper exists in this codebase, so this isn't
// a new one. Dates only (no time component — week_start/week_end are
// plain `date` columns on the backend).
function formatDate(value) {
  if (!value) return ''
  return new Date(value).toLocaleDateString(locale.value === 'bn' ? 'bn-BD' : 'en-US', {
    month: 'short',
    day: 'numeric',
  })
}

const weekRange = computed(() => `${formatDate(props.challenge.week_start)} – ${formatDate(props.challenge.week_end)}`)

// Content for the in-browser "Download Image" studio (ShareCardStudio).
const shareCard = computed(() => ({
  brand: t('nav.site_name'),
  eyebrow: t('weekly_challenge.eyebrow'),
  title: displayTitle.value || '',
  subtitle: displayDescription.value,
  chips: [weekRange.value],
  stats: [
    { value: problem.value.validation_summary?.have_problem ?? 0, label: t('share.card.stat_have_problem') },
    { value: problem.value.validation_summary?.need_solution ?? 0, label: t('share.card.stat_need_solution') },
    { value: problem.value.builder_count ?? 0, label: t('share.card.stat_builders') },
  ],
  cta: t('share.card.cta_problem'),
  linkLabel: shareLinkLabel(shareUrl.value),
}))
</script>

<template>
  <div class="group rounded-[20px] bg-gradient-to-br from-[#EAF8FA] to-[#BDEAF0] p-[30px] shadow-[0_18px_40px_-28px_rgba(19,78,108,0.25)] transition duration-300 hover:-translate-y-1 hover:shadow-[0_28px_52px_-24px_rgba(19,78,108,0.32)]">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <span class="inline-flex w-fit rounded-full bg-white px-3 py-[6px] text-[12px] font-bold tracking-wide text-secondary uppercase shadow-sm">
        {{ t('weekly_challenge.eyebrow') }}
      </span>
      <span class="text-xs font-semibold text-secondary/70">{{ t('weekly_challenge.this_week_label') }} · {{ weekRange }}</span>
    </div>

    <h3 class="mt-3 text-[22px] leading-snug font-bold text-secondary sm:text-2xl">{{ displayTitle }}</h3>
    <p v-if="displayDescription" class="mt-2.5 text-[15px] leading-relaxed text-[#6B697A]">{{ displayDescription }}</p>

    <!-- Trust line — makes clear this is a real, submitted problem, not
         something Jogaar invented. See docs/WEEKLY_CHALLENGE_DESIGN.md §7. -->
    <p class="mt-3 text-xs font-semibold text-secondary/50">{{ t('weekly_challenge.based_on_real_problem') }}</p>

    <!-- Real metrics only, no fake urgency — a stat-tile grid (same visual
         language as ValidationButtons.vue/SolutionSignalButtons.vue
         elsewhere in the app) instead of a plain bullet list. -->
    <div class="mt-5 grid grid-cols-3 gap-2 sm:grid-cols-5">
      <div class="rounded-xl bg-white/70 px-2 py-3 text-center shadow-sm transition group-hover:bg-white">
        <div class="text-lg font-extrabold text-secondary">{{ challenge.validation_summary?.have_problem ?? 0 }}</div>
        <div class="mt-0.5 text-[10.5px] font-semibold tracking-wide text-secondary/60 uppercase">{{ t('weekly_challenge.tile_have_problem') }}</div>
      </div>
      <div class="rounded-xl bg-white/70 px-2 py-3 text-center shadow-sm transition group-hover:bg-white">
        <div class="text-lg font-extrabold text-secondary">{{ challenge.validation_summary?.need_solution ?? 0 }}</div>
        <div class="mt-0.5 text-[10.5px] font-semibold tracking-wide text-secondary/60 uppercase">{{ t('weekly_challenge.tile_need_solution') }}</div>
      </div>
      <div class="rounded-xl bg-white/70 px-2 py-3 text-center shadow-sm transition group-hover:bg-white">
        <div class="text-lg font-extrabold text-secondary">{{ challenge.validation_summary?.willing_to_pay ?? 0 }}</div>
        <div class="mt-0.5 text-[10.5px] font-semibold tracking-wide text-secondary/60 uppercase">{{ t('weekly_challenge.tile_willing_to_pay') }}</div>
      </div>
      <div class="rounded-xl bg-white/70 px-2 py-3 text-center shadow-sm transition group-hover:bg-white">
        <div class="text-lg font-extrabold text-secondary">{{ challenge.builder_count ?? 0 }}</div>
        <div class="mt-0.5 text-[10.5px] font-semibold tracking-wide text-secondary/60 uppercase">{{ t('weekly_challenge.tile_builders') }}</div>
      </div>
      <div class="col-span-3 rounded-xl bg-white/70 px-2 py-3 text-center shadow-sm transition group-hover:bg-white sm:col-span-1">
        <div class="text-lg font-extrabold text-secondary">{{ challenge.solution_count ?? 0 }}</div>
        <div class="mt-0.5 text-[10.5px] font-semibold tracking-wide text-secondary/60 uppercase">{{ t('weekly_challenge.tile_solutions') }}</div>
      </div>
    </div>

    <div class="mt-5 flex flex-wrap items-center gap-3">
      <NuxtLink
        :to="$localePath(`/problems/${problem.slug}`)"
        class="inline-flex items-center gap-1.5 rounded-md bg-secondary px-5 py-2 text-sm font-semibold text-white transition hover:bg-secondary/90 hover:gap-2.5 focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
      >
        {{ t('weekly_challenge.explore_problem') }}
        <span aria-hidden="true">&rarr;</span>
      </NuxtLink>
    </div>

    <!-- The existing builder-commitment flow, reused as-is ("I'm Building
         This") — no second builder system. See BuilderCommitment.vue
         (also used on the Problem detail page and Can You Solve This?). -->
    <div class="mt-4">
      <BuilderCommitment :problem="problem" />
    </div>

    <div class="mt-4 border-t border-white/60 pt-4">
      <ShareButtons
        :url="shareUrl"
        :title="displayTitle"
        card-type="weekly_challenge"
        entity-type="weekly_challenge"
        :entity-id="challenge.id"
        :image-url="cardImageUrl"
        :card="shareCard"
      />
    </div>
  </div>
</template>
