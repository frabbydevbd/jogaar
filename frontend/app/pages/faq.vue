<script setup>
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
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${route.fullPath}` }],
})
</script>

<template>
  <div class="max-w-2xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-semibold mb-6">{{ t('faq.title') }}</h1>

    <p v-if="cmsStore.errors.faqs" class="text-red-600" role="alert">{{ cmsStore.errors.faqs }}</p>
    <p v-else-if="!cmsStore.loading.faqs && !cmsStore.faqs.length">{{ t('faq.none_found') }}</p>

    <div v-else class="flex flex-col gap-8">
      <section v-for="group in groups" :key="group.category ?? '_'">
        <h2 v-if="group.category" class="text-lg font-semibold mb-3">{{ group.category }}</h2>

        <div class="flex flex-col gap-2">
          <details v-for="faq in group.faqs" :key="faq.id" class="rounded-md border border-gray-200 p-3">
            <summary class="cursor-pointer font-medium text-gray-900">{{ displayQuestion(faq) }}</summary>
            <p class="mt-2 text-sm text-gray-700 whitespace-pre-line">{{ displayAnswer(faq) }}</p>
          </details>
        </div>
      </section>
    </div>
  </div>
</template>
