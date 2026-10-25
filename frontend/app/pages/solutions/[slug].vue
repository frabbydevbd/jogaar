<script setup>
import SolutionFeedbackForm from '~/modules/solutions/components/SolutionFeedbackForm.vue'
import SolutionFeedbackList from '~/modules/solutions/components/SolutionFeedbackList.vue'
import SolutionSignalButtons from '~/modules/solutions/components/SolutionSignalButtons.vue'
import BackLink from '~/components/ui/BackLink.vue'
import ShareButtons from '~/components/ui/ShareButtons.vue'
import { shareLinkLabel } from '~/utils/shareCard'
import { breadcrumbJsonLd, jsonLdScript, seoDescription } from '~/utils/seo'

const { t, locale } = useI18n()
const route = useRoute()
const config = useRuntimeConfig()
const solutionsStore = useSolutionsStore()

const result = await solutionsStore.fetchSolution(route.params.slug)

if (!result.success) {
  throw createError({ statusCode: 404, statusMessage: t('solutions.not_found') })
}

const displayTitle = computed(() => (locale.value === 'bn' ? solutionsStore.current?.title_bn || solutionsStore.current?.title : solutionsStore.current?.title))
const displayDescription = computed(() => (locale.value === 'bn' ? solutionsStore.current?.description_bn || solutionsStore.current?.description : solutionsStore.current?.description))

const publishedDate = computed(() => {
  if (!solutionsStore.current?.published_at) return ''
  return new Date(solutionsStore.current.published_at).toLocaleDateString(locale.value === 'bn' ? 'bn-BD' : 'en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  })
})

const shareUrl = computed(() => `${config.public.siteUrl}${route.path}`)
const cardImageUrl = computed(() => `${config.public.apiBase}/social-cards/solution/${route.params.slug}`)

// Content for the in-browser "Download Image" studio (ShareCardStudio).
const shareCard = computed(() => {
  const s = solutionsStore.current
  if (!s) return null
  const signals = s.signal_summary || {}
  return {
    brand: t('nav.site_name'),
    eyebrow: t('share.card.solution_eyebrow'),
    title: displayTitle.value || '',
    subtitle: displayDescription.value,
    chips: [],
    stats: [
      { value: signals.interested ?? 0, label: t('solutions.signals.interested') },
      { value: signals.would_use ?? 0, label: t('solutions.signals.would_use') },
      { value: signals.would_pay ?? 0, label: t('solutions.signals.would_pay') },
    ],
    cta: t('share.card.cta_solution'),
    linkLabel: shareLinkLabel(shareUrl.value),
  }
})

const localePath = useLocalePath()
const metaDescription = computed(() => seoDescription(displayDescription.value, t('home.hero_subtitle')))

useSeoMeta({
  title: () => displayTitle.value,
  description: () => metaDescription.value,
  ogTitle: () => displayTitle.value,
  ogDescription: () => metaDescription.value,
  ogImage: () => cardImageUrl.value,
  ogType: 'article',
  ogUrl: () => shareUrl.value,
  twitterCard: 'summary_large_image',
  twitterTitle: () => displayTitle.value,
  twitterDescription: () => metaDescription.value,
  twitterImage: () => cardImageUrl.value,
})

// Flat, non-nested URL — see docs/SOLUTION_DOMAIN_DESIGN.md §21 (same
// convention as /problems/{slug}'s own canonical, docs/PROBLEM_DISCOVERY_DESIGN.md §13).
useHead({
  link: [{ rel: 'canonical', href: () => shareUrl.value }],
  script: () => [
    jsonLdScript('breadcrumbs', breadcrumbJsonLd(config.public.siteUrl, [
      { name: t('nav.site_name'), path: localePath('/') },
      { name: t('solutions.list_title'), path: localePath('/solutions') },
      { name: displayTitle.value, path: route.path },
    ])),
  ],
})
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <template v-if="solutionsStore.current">
      <BackLink :to="$localePath(`/problems/${solutionsStore.current.problem.slug}`)">{{ t('solutions.back_to_problem') }}</BackLink>

      <!-- Same left-main/right-sidebar split as the problem detail page:
           the solution's own story (title, description, feedback) reads
           left-to-right as the primary content; the related problem and
           the signal buttons are reference/secondary actions, so they sit
           in the sidebar instead of interrupting the read. -->
      <div class="grid gap-6 lg:grid-cols-3 lg:items-start">
        <div v-reveal-stagger class="flex flex-col gap-6 lg:col-span-2">
          <div class="rounded-2xl border border-[#E7E6F0] bg-white p-6">
            <h1 class="text-[26px] font-bold text-secondary sm:text-[28px]">{{ displayTitle }}</h1>

            <p class="mt-2 text-sm text-[#9B99A8]">
              {{ t('solutions.by', { name: solutionsStore.current.user.name }) }}
              <span v-if="publishedDate">&middot; {{ publishedDate }}</span>
            </p>

            <p class="mt-5 text-[15px] leading-relaxed whitespace-pre-line text-[#42414E]">{{ displayDescription }}</p>

            <div v-if="solutionsStore.current.website_url || solutionsStore.current.demo_url" class="mt-6 flex flex-wrap gap-3">
              <a
                v-if="solutionsStore.current.website_url"
                :href="solutionsStore.current.website_url"
                target="_blank"
                rel="noopener noreferrer"
                class="rounded-md bg-secondary px-4 py-1.5 text-sm font-medium text-white hover:bg-secondary/90"
              >
                {{ t('solutions.visit_website') }} <span class="sr-only">{{ t('solutions.opens_new_tab') }}</span>
              </a>
              <a
                v-if="solutionsStore.current.demo_url"
                :href="solutionsStore.current.demo_url"
                target="_blank"
                rel="noopener noreferrer"
                class="rounded-md border border-gray-300 px-4 py-1.5 text-sm font-medium text-gray-700 hover:border-secondary"
              >
                {{ t('solutions.view_demo') }} <span class="sr-only">{{ t('solutions.opens_new_tab') }}</span>
              </a>
            </div>

            <div class="mt-5 border-t border-[#EFEEF5] pt-5">
              <ShareButtons
                :url="shareUrl"
                :title="displayTitle"
                card-type="solution"
                entity-type="solution"
                :entity-id="solutionsStore.current.id"
                :image-url="cardImageUrl"
                :card="shareCard"
              />
            </div>
          </div>

          <div class="rounded-2xl border border-[#E7E6F0] bg-white p-6">
            <SolutionFeedbackList :solution="solutionsStore.current" />
            <div class="mt-4 border-t border-[#EFEEF5] pt-4">
              <SolutionFeedbackForm :solution="solutionsStore.current" />
            </div>
          </div>
        </div>

        <div v-reveal-stagger class="flex flex-col gap-5">
          <div class="rounded-2xl border border-[#E7E6F0] bg-white p-5">
            <h2 class="mb-1.5 text-sm font-bold text-secondary">{{ t('solutions.related_problem') }}</h2>
            <NuxtLink :to="$localePath(`/problems/${solutionsStore.current.problem.slug}`)" class="text-sm text-secondary hover:underline">
              {{ solutionsStore.current.problem.title }}
            </NuxtLink>
          </div>

          <SolutionSignalButtons :solution="solutionsStore.current" />
        </div>
      </div>
    </template>
  </div>
</template>
