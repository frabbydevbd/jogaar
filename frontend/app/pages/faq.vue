<script setup>
import { canonicalPath, jsonLdScript } from '~/utils/seo'
import EmptyState from '~/components/ui/EmptyState.vue'

const { t, locale } = useI18n()
const route = useRoute()
const config = useRuntimeConfig()
const cmsStore = useCmsStore()

// SSR-fetched — same convention as every other public content page, see
// docs/FRONTEND_ROUTES.md §6.
await cmsStore.fetchFaqs()

function displayQuestion(faq) {
  return locale.value === 'bn' ? faq.question_bn || faq.question : faq.question
}

function displayAnswer(faq) {
  return locale.value === 'bn' ? faq.answer_bn || faq.answer : faq.answer
}

// Grouped by category only when more than one distinct category is
// present in the data — a trivial client-side group-by, no dedicated
// backend shape needed for this (see FaqService::listPublic()'s own note).
const categories = computed(() => [...new Set(cmsStore.faqs.map((faq) => faq.category).filter(Boolean))])

const groups = computed(() => {
  if (categories.value.length < 2) {
    return [{ category: null, faqs: cmsStore.faqs }]
  }

  const uncategorized = cmsStore.faqs.filter((faq) => !faq.category)
  const grouped = categories.value.map((category) => ({
    category,
    faqs: cmsStore.faqs.filter((faq) => faq.category === category),
  }))

  return uncategorized.length ? [...grouped, { category: null, faqs: uncategorized }] : grouped
})

useSeoMeta({
  title: t('faq.title'),
  description: t('seo.faq_description'),
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${canonicalPath(route)}` }],
  // schema.org FAQPage — the same questions/answers the page shows.
  script: () => (cmsStore.faqs.length
    ? [jsonLdScript('faq', {
        '@context': 'https://schema.org',
        '@type': 'FAQPage',
        mainEntity: cmsStore.faqs.map((faq) => ({
          '@type': 'Question',
          name: displayQuestion(faq),
          acceptedAnswer: { '@type': 'Answer', text: displayAnswer(faq) },
        })),
      })]
    : []),
})
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
   <div class="max-w-2xl mx-auto">
    <h1 class="text-[32px] font-bold text-secondary">{{ t('faq.title') }}</h1>

    <p v-if="cmsStore.errors.faqs" class="mt-6 text-red-600" role="alert">{{ cmsStore.errors.faqs }}</p>
    <EmptyState v-else-if="!cmsStore.loading.faqs && !cmsStore.faqs.length" :text="t('faq.none_found')" />

    <div v-else class="mt-8 flex flex-col gap-10">
      <section v-for="group in groups" :key="group.category ?? '_'">
        <h2 v-if="group.category" class="mb-3 text-xs font-bold tracking-wide text-[#9B99A8] uppercase">{{ group.category }}</h2>

        <div v-reveal-stagger class="flex flex-col gap-2">
          <details
            v-for="faq in group.faqs"
            :key="faq.id"
            class="group rounded-2xl border border-[#E7E6F0] bg-white px-5 py-4 transition-colors open:border-secondary/25 open:bg-secondary/3"
          >
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-[15px] font-semibold text-secondary [&::-webkit-details-marker]:hidden">
              {{ displayQuestion(faq) }}
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-secondary/40 transition-transform duration-200 group-open:rotate-180">
                <polyline points="6 9 12 15 18 9"></polyline>
              </svg>
            </summary>
            <p class="mt-3 text-sm leading-relaxed whitespace-pre-line text-[#6B697A]">{{ displayAnswer(faq) }}</p>
          </details>
        </div>
      </section>
    </div>
   </div>
  </div>
</template>
