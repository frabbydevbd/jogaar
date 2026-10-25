<script setup>
import { canonicalPath } from '~/utils/seo'
import ChallengeCard from '~/modules/can-you-solve-this/components/ChallengeCard.vue'
import EmptyState from '~/components/ui/EmptyState.vue'

const { t } = useI18n()
const route = useRoute()
const config = useRuntimeConfig()
const canYouSolveThisStore = useCanYouSolveThisStore()

// SSR-fetched so the page (and its SEO metadata) is present in the
// initial HTML — same convention as pages/problem-pulse.vue, see
// docs/FRONTEND_ROUTES.md §6.
await canYouSolveThisStore.fetchCurrent()

const displayTitle = computed(() => canYouSolveThisStore.current?.title || t('can_you_solve.title'))
const displayIntro = computed(() => canYouSolveThisStore.current?.intro || t('can_you_solve.meta_description'))
// The backend's own branded card — see docs/SOCIAL_CARDS_DESIGN.md. Only
// meaningful (and only generated) while a challenge is actually active —
// omit og:image entirely on the empty state rather than pointing at a
// card that would 404.
const cardImageUrl = computed(() => (canYouSolveThisStore.current ? `${config.public.apiBase}/social-cards/can-you-solve-this` : undefined))

// Reflects the current challenge when one exists — a generic fallback
// otherwise, per the task's own "if the page references a specific
// current challenge, metadata should reflect it" instruction.
useSeoMeta({
  title: () => displayTitle.value,
  description: () => displayIntro.value,
  ogTitle: () => displayTitle.value,
  ogDescription: () => displayIntro.value,
  ogImage: () => cardImageUrl.value,
  ogType: 'website',
  ogUrl: () => `${config.public.siteUrl}${route.fullPath}`,
  twitterCard: () => (cardImageUrl.value ? 'summary_large_image' : 'summary'),
  twitterTitle: () => displayTitle.value,
  twitterDescription: () => displayIntro.value,
  twitterImage: () => cardImageUrl.value,
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${canonicalPath(route)}` }],
})
</script>

<template>
  <div class="mx-auto max-w-[760px] px-8 pt-16 pb-8">
    <p v-if="canYouSolveThisStore.errors.fetch" class="text-red-600" role="alert">{{ canYouSolveThisStore.errors.fetch }}</p>

    <template v-else>
      <h1 class="sr-only">{{ t('can_you_solve.title') }}</h1>

      <ChallengeCard v-if="canYouSolveThisStore.current" v-reveal :challenge="canYouSolveThisStore.current" />
      <EmptyState v-else-if="canYouSolveThisStore.fetched" :text="t('can_you_solve.none_active')" />
    </template>
  </div>
</template>
