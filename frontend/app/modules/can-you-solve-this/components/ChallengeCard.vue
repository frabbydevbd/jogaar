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
const shareUrl = computed(() => `${config.public.siteUrl}${localePath('/can-you-solve-this')}`)
const cardImageUrl = computed(() => `${config.public.apiBase}/social-cards/can-you-solve-this`)

const displayTitle = computed(() => (locale.value === 'bn' ? props.challenge.title_bn || props.challenge.title : props.challenge.title))
const displayIntro = computed(() => (locale.value === 'bn' ? props.challenge.intro_bn || props.challenge.intro : props.challenge.intro))

const problem = computed(() => props.challenge.problem)
const categoryName = computed(() => (locale.value === 'bn' ? problem.value.category?.name_bn || problem.value.category?.name : problem.value.category?.name))
const locationName = computed(() => (locale.value === 'bn' ? problem.value.location?.name_bn || problem.value.location?.name : problem.value.location?.name))

// Content for the in-browser "Download Image" studio (ShareCardStudio).
const shareCard = computed(() => ({
  brand: t('nav.site_name'),
  eyebrow: t('can_you_solve.eyebrow'),
  title: displayTitle.value || '',
  subtitle: displayIntro.value,
  chips: [locationName.value, categoryName.value].filter(Boolean),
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
  <div class="group rounded-[20px] bg-gradient-to-br from-white to-[#E4F6F8] p-[30px] shadow-[0_18px_40px_-28px_rgba(19,78,108,0.25)] transition duration-300 hover:-translate-y-1 hover:shadow-[0_28px_52px_-24px_rgba(19,78,108,0.32)]">
    <span class="inline-flex w-fit rounded-full bg-white px-3 py-[6px] text-[12px] font-bold tracking-wide text-secondary uppercase shadow-sm">
      {{ t('can_you_solve.eyebrow') }}
    </span>

    <h3 class="mt-3 text-[22px] leading-snug font-bold text-secondary sm:text-2xl">{{ displayTitle }}</h3>
    <p v-if="displayIntro" class="mt-2.5 text-[15px] leading-relaxed text-[#6B697A]">{{ displayIntro }}</p>

    <div v-if="categoryName || locationName" class="mt-3.5 flex flex-wrap gap-2 text-xs">
      <span v-if="locationName" class="inline-flex w-fit rounded-full bg-white/70 px-3 py-[5px] shadow-sm text-[11.5px] font-bold tracking-wide text-secondary">
        {{ t('can_you_solve.location_label', { name: locationName }) }}
      </span>
      <span v-if="categoryName" class="inline-flex w-fit rounded-full bg-white/70 px-3 py-[5px] shadow-sm text-[11.5px] font-bold tracking-wide text-secondary">
        {{ t('can_you_solve.category_label', { name: categoryName }) }}
      </span>
    </div>

    <!-- Real metrics only, no fake urgency — a stat-tile grid (same visual
         language as ValidationButtons.vue/SolutionSignalButtons.vue
         elsewhere in the app) instead of a plain bullet list, so the
         numbers actually pop. -->
    <div class="mt-5 grid grid-cols-3 gap-2 sm:grid-cols-5">
      <div class="rounded-xl bg-white/70 px-2 py-3 text-center shadow-sm transition group-hover:bg-white">
        <div class="text-lg font-extrabold text-secondary">{{ problem.validation_summary?.have_problem ?? 0 }}</div>
        <div class="mt-0.5 text-[10.5px] font-semibold tracking-wide text-secondary/60 uppercase">{{ t('can_you_solve.tile_have_problem') }}</div>
      </div>
      <div class="rounded-xl bg-white/70 px-2 py-3 text-center shadow-sm transition group-hover:bg-white">
        <div class="text-lg font-extrabold text-secondary">{{ problem.validation_summary?.need_solution ?? 0 }}</div>
        <div class="mt-0.5 text-[10.5px] font-semibold tracking-wide text-secondary/60 uppercase">{{ t('can_you_solve.tile_need_solution') }}</div>
      </div>
      <div class="rounded-xl bg-white/70 px-2 py-3 text-center shadow-sm transition group-hover:bg-white">
        <div class="text-lg font-extrabold text-secondary">{{ problem.validation_summary?.willing_to_pay ?? 0 }}</div>
        <div class="mt-0.5 text-[10.5px] font-semibold tracking-wide text-secondary/60 uppercase">{{ t('can_you_solve.tile_willing_to_pay') }}</div>
      </div>
      <div class="rounded-xl bg-white/70 px-2 py-3 text-center shadow-sm transition group-hover:bg-white">
        <div class="text-lg font-extrabold text-secondary">{{ problem.builder_count ?? 0 }}</div>
        <div class="mt-0.5 text-[10.5px] font-semibold tracking-wide text-secondary/60 uppercase">{{ t('can_you_solve.tile_builders') }}</div>
      </div>
      <div class="col-span-3 rounded-xl bg-white/70 px-2 py-3 text-center shadow-sm transition group-hover:bg-white sm:col-span-1">
        <div class="text-lg font-extrabold text-secondary">{{ problem.solution_count ?? 0 }}</div>
        <div class="mt-0.5 text-[10.5px] font-semibold tracking-wide text-secondary/60 uppercase">{{ t('can_you_solve.tile_solutions') }}</div>
      </div>
    </div>

    <div class="mt-5 flex flex-wrap items-center gap-3">
      <NuxtLink
        :to="$localePath(`/problems/${problem.slug}`)"
        class="inline-flex items-center gap-1.5 rounded-md bg-secondary px-5 py-2 text-sm font-semibold text-white transition hover:bg-secondary/90 hover:gap-2.5 focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
      >
        {{ t('can_you_solve.view_problem') }}
        <span aria-hidden="true">&rarr;</span>
      </NuxtLink>
    </div>

    <!-- The existing builder-commitment flow, reused as-is — no second
         builder system. See BuilderCommitment.vue (also used on the
         Problem detail page itself). -->
    <div class="mt-4">
      <BuilderCommitment :problem="problem" />
    </div>

    <div class="mt-4 border-t border-white/60 pt-4">
      <ShareButtons
        :url="shareUrl"
        :title="displayTitle"
        card-type="can_you_solve_this"
        entity-type="problem"
        :entity-id="problem.id"
        :image-url="cardImageUrl"
        :card="shareCard"
      />
    </div>
  </div>
</template>
