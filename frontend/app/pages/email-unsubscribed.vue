<script setup>
/**
 * Landing page for the one-click "unsubscribe" link in notification
 * e-mails (backend EmailPreferenceController). Not indexed.
 */
const { t } = useI18n()

useSeoMeta({ title: t('unsubscribed.title'), robots: 'noindex, nofollow' })
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-6 pt-16 pb-12">
    <div v-reveal class="mx-auto max-w-md rounded-2xl border border-[#E7E6F0] bg-white p-8 text-center">
      <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-primary/15 text-secondary" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12" /></svg>
      </div>
      <h1 class="mt-4 text-xl font-bold text-secondary">{{ t('unsubscribed.title') }}</h1>
      <p class="mt-2 text-sm leading-relaxed text-[#6B697A]">{{ t('unsubscribed.body') }}</p>
      <NuxtLink :to="$localePath('/profile')" class="mt-6 inline-block text-sm font-semibold text-secondary hover:underline">
        {{ t('unsubscribed.manage') }} &rarr;
      </NuxtLink>
    </div>
  </div>
</template>
