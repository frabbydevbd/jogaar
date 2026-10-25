<script setup>
import { canonicalPath } from '~/utils/seo'
import WeeklyChallengeCard from '~/modules/weekly-challenge/components/WeeklyChallengeCard.vue'
import EmptyState from '~/components/ui/EmptyState.vue'

const { t } = useI18n()
const route = useRoute()
const config = useRuntimeConfig()
const weeklyChallengeStore = useWeeklyChallengeStore()

// SSR-fetched so the page (and its SEO metadata) is present in the initial
// HTML — same convention as pages/problem-pulse.vue/can-you-solve-this.vue.
// See docs/FRONTEND_ROUTES.md §6.
await weeklyChallengeStore.fetchCurrent()

const displayTitle = computed(() => weeklyChallengeStore.current?.title || t('weekly_challenge.title'))
const displayDescription = computed(() => weeklyChallengeStore.current?.description || t('weekly_challenge.meta_description'))
// The backend's own branded card — see docs/SOCIAL_CARDS_DESIGN.md. Only
// present while a challenge is actually current, same reasoning as
// can-you-solve-this.vue.
const cardImageUrl = computed(() => (weeklyChallengeStore.current ? `${config.public.apiBase}/social-cards/weekly-challenge` : undefined))

// Reflects the current challenge when one exists — a generic fallback
// otherwise, same convention as can-you-solve-this.vue.
useSeoMeta({
  title: () => displayTitle.value,
  description: () => displayDescription.value,
  ogTitle: () => displayTitle.value,
  ogDescription: () => displayDescription.value,
  ogImage: () => cardImageUrl.value,
  ogType: 'website',
  ogUrl: () => `${config.public.siteUrl}${route.fullPath}`,
  twitterCard: () => (cardImageUrl.value ? 'summary_large_image' : 'summary'),
  twitterTitle: () => displayTitle.value,
  twitterDescription: () => displayDescription.value,
  twitterImage: () => cardImageUrl.value,
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${canonicalPath(route)}` }],
})
</script>

<template>
  <div class="mx-auto max-w-[760px] px-8 pt-16 pb-8">
    <p v-if="weeklyChallengeStore.errors.fetch" class="text-red-600" role="alert">{{ weeklyChallengeStore.errors.fetch }}</p>

    <template v-else>
      <h1 class="sr-only">{{ t('weekly_challenge.title') }}</h1>

      <WeeklyChallengeCard v-if="weeklyChallengeStore.current" v-reveal :challenge="weeklyChallengeStore.current" />
      <EmptyState v-else-if="weeklyChallengeStore.fetched" :text="t('weekly_challenge.none_active')" />
    </template>
  </div>
</template>
