<script setup>
/**
 * Matches the approved homepage mockup's Recent Solutions card exactly
 * (Design canvas "Jogaar Homepage Redesign", Main.dc.html `.sol-tag`/
 * `.card`) — one consistent chip color rather than the mockup's
 * per-category hand-picked colors, since real categories are open-ended,
 * not a fixed palette-matched set. The mockup's bottom stats line
 * ("[18] interested · [9] would use") was fake data with no backend
 * source (see docs/SOLUTION_DOMAIN_DESIGN.md §15/listPublic()'s own
 * comment) — real attribution ("by {name}") fills that slot instead.
 *
 * Never shows status, quality/validation score, or builder-commitment
 * state — a published Solution is not "verified," "best," or "solved,"
 * see docs/SOLUTION_DOMAIN_DESIGN.md §4/§15.
 */
const { locale, t } = useI18n()

const props = defineProps({
  solution: { type: Object, required: true },
})

const displayTitle = computed(() => (locale.value === 'bn' ? props.solution.title_bn || props.solution.title : props.solution.title))
const displayDescription = computed(() => (locale.value === 'bn' ? props.solution.description_bn || props.solution.description : props.solution.description))
const problemTitle = computed(() => props.solution.problem?.title ?? null)

// Same inline formatDate pattern as SolutionFeedbackList.vue/pages/solutions/[slug].vue
// — no shared date helper exists in this codebase, so this isn't a new one.
const publishedDate = computed(() => {
  if (!props.solution.published_at) return ''
  return new Date(props.solution.published_at).toLocaleDateString(locale.value === 'bn' ? 'bn-BD' : 'en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  })
})
</script>

<template>
  <NuxtLink
    :to="$localePath(`/solutions/${solution.slug}`)"
    class="block rounded-[20px] border border-[#E7E6F0] bg-white p-[26px] transition-transform duration-200 hover:-translate-y-1.5 hover:border-[#D9D7E6] hover:shadow-[0_28px_52px_-28px_rgba(19,78,108,0.22)] focus:outline-none focus:ring-2 focus:ring-secondary"
  >
    <span class="inline-flex w-fit rounded-full bg-secondary/8 px-3 py-[5px] text-[11.5px] font-bold tracking-wide text-secondary">{{ t('solutions.section_title') }}</span>
    <div class="mt-2.5 text-base leading-snug font-bold text-secondary">{{ displayTitle }}</div>
    <p v-if="problemTitle" class="mt-1.5 text-[13px] leading-relaxed text-[#6B697A]">{{ t('home.solution_for', { title: problemTitle }) }}</p>
    <p v-if="displayDescription" class="mt-1.5 text-[13px] leading-relaxed text-[#6B697A] line-clamp-2">{{ displayDescription }}</p>

    <div v-if="solution.website_url || solution.demo_url" class="mt-2.5 flex flex-wrap gap-1.5">
      <span v-if="solution.website_url" class="rounded-full bg-[#F3F2F9] px-2 py-0.5 text-[11px] text-[#6B697A]">{{ t('solutions.has_website') }}</span>
      <span v-if="solution.demo_url" class="rounded-full bg-[#F3F2F9] px-2 py-0.5 text-[11px] text-[#6B697A]">{{ t('solutions.has_demo') }}</span>
    </div>

    <div class="mt-2.5 h-px bg-[#EFEEF5]"></div>
    <p class="mt-2.5 text-[12.5px] text-[#9B99A8]">
      {{ t('solutions.card.by', { name: solution.user.name }) }}
      <template v-if="publishedDate">&middot; {{ publishedDate }}</template>
    </p>
  </NuxtLink>
</template>
