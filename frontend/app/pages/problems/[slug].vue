<script setup>
import BuilderCommitment from '~/modules/problems/components/BuilderCommitment.vue'
import CommentSection from '~/modules/problems/components/CommentSection.vue'
import EvidenceList from '~/modules/problems/components/EvidenceList.vue'
import ValidationButtons from '~/modules/problems/components/ValidationButtons.vue'
import SolutionsSection from '~/modules/solutions/components/SolutionsSection.vue'
import BackLink from '~/components/ui/BackLink.vue'
import ShareButtons from '~/components/ui/ShareButtons.vue'
import { shareLinkLabel } from '~/utils/shareCard'
import { breadcrumbJsonLd, canonicalPath, jsonLdScript, seoDescription } from '~/utils/seo'

const { t, locale } = useI18n()
const route = useRoute()
const config = useRuntimeConfig()
const problemsStore = useProblemsStore()

const result = await problemsStore.fetchProblem(route.params.slug)

if (!result.success) {
  throw createError({ statusCode: 404, statusMessage: t('problems.not_found') })
}

// Comments live on their own endpoint, not embedded in ProblemResource —
// see docs/COMMENT_DOMAIN_DESIGN.md §11 — so they're fetched separately,
// by the problem's id (not slug), same as validation-summary/builders.
await problemsStore.fetchComments(problemsStore.current.id)

// The backend's own branded 1200×630 PNG card — see
// docs/SOCIAL_CARDS_DESIGN.md. Absolute URL required for og:image/
// twitter:image (both must be fully-qualified, never relative).
const localePath = useLocalePath()
const shareUrl = computed(() => `${config.public.siteUrl}${canonicalPath(route)}`)

// The page's own language: Bangla title/description when they exist.
const isBn = computed(() => locale.value === 'bn')
const displayTitle = computed(() => (isBn.value ? problemsStore.current?.title_bn || problemsStore.current?.title : problemsStore.current?.title) || '')
const displayDescription = computed(() => (isBn.value ? problemsStore.current?.description_bn || problemsStore.current?.description : problemsStore.current?.description) || '')
const metaDescription = computed(() => seoDescription(displayDescription.value, t('home.hero_subtitle')))
const nameOf = (item) => (item ? (isBn.value ? item.name_bn || item.name : item.name) : '')
const cardImageUrl = computed(() => `${config.public.apiBase}/social-cards/problem/${route.params.slug}`)

// Content for the in-browser "Download Image" studio (ShareCardStudio).
const shareCard = computed(() => {
  const p = problemsStore.current
  if (!p) return null
  const bn = locale.value === 'bn'
  const pick = (item) => (item ? (bn ? item.name_bn || item.name : item.name) : null)
  return {
    brand: t('nav.site_name'),
    eyebrow: t('share.card.problem_eyebrow'),
    title: (bn ? p.title_bn || p.title : p.title) || '',
    subtitle: bn ? p.description_bn || p.description : p.description,
    chips: [pick(p.location), pick(p.category)].filter(Boolean),
    stats: [
      { value: p.validation_summary?.have_problem ?? 0, label: t('share.card.stat_have_problem') },
      { value: p.validation_summary?.need_solution ?? 0, label: t('share.card.stat_need_solution') },
      { value: p.builder_count ?? 0, label: t('share.card.stat_builders') },
    ],
    cta: t('share.card.cta_problem'),
    linkLabel: shareLinkLabel(shareUrl.value),
  }
})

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

useHead({
  link: [{ rel: 'canonical', href: () => shareUrl.value }],
  // Home › Problems › (category) › this problem — shown as the result's
  // breadcrumb trail in Google instead of the raw URL.
  script: () => [
    jsonLdScript('breadcrumbs', breadcrumbJsonLd(config.public.siteUrl, [
      { name: t('nav.site_name'), path: localePath('/') },
      { name: t('problems.list_title'), path: localePath('/problems') },
      problemsStore.current?.category && { name: nameOf(problemsStore.current.category), path: localePath(`/categories/${problemsStore.current.category.slug}`) },
      { name: displayTitle.value, path: route.path },
    ])),
  ],
})

const reportReason = ref('spam')
const reportNote = ref('')
const reportSent = ref(false)

async function submitReport() {
  const result = await problemsStore.reportProblem(problemsStore.current.id, {
    reason: reportReason.value,
    note: reportNote.value,
  })
  if (result.success) reportSent.value = true
}
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <template v-if="problemsStore.current">
      <BackLink :to="$localePath('/problems')">{{ t('problems.list_title') }}</BackLink>

      <!-- The main story (title/description/evidence/comments) is the
           reason a visitor is here — it gets the wide left column. The
           action/status widgets (validate, commit, solutions, report) are
           secondary to reading the problem, so they sit in a narrower
           right-hand sidebar instead of interrupting the main content. -->
      <div class="grid gap-6 lg:grid-cols-3 lg:items-start">
        <div v-reveal-stagger class="flex flex-col gap-6 lg:col-span-2">
          <div class="rounded-2xl border border-[#E7E6F0] bg-white p-6">
            <h1 class="text-[26px] font-bold text-secondary sm:text-[28px]">{{ displayTitle }}</h1>
            <div class="mt-3 flex flex-wrap gap-2">
              <span v-if="problemsStore.current.category" class="inline-flex rounded-lg bg-secondary/8 px-2.5 py-1 text-[11px] font-bold tracking-wide text-secondary uppercase">{{ $ln(problemsStore.current.category) }}</span>
              <span v-if="problemsStore.current.industry" class="inline-flex rounded-lg bg-secondary/8 px-2.5 py-1 text-[11px] font-bold tracking-wide text-secondary uppercase">{{ $ln(problemsStore.current.industry) }}</span>
              <span v-if="problemsStore.current.location" class="inline-flex rounded-lg bg-secondary/8 px-2.5 py-1 text-[11px] font-bold tracking-wide text-secondary uppercase">{{ $ln(problemsStore.current.location) }}</span>
            </div>

            <p class="mt-5 text-[15px] leading-relaxed whitespace-pre-line text-[#42414E]">{{ displayDescription }}</p>

            <div class="mt-5 border-t border-[#EFEEF5] pt-5">
              <ShareButtons
                :url="shareUrl"
                :title="displayTitle"
                card-type="problem"
                entity-type="problem"
                :entity-id="problemsStore.current.id"
                :image-url="cardImageUrl"
                :card="shareCard"
              />
            </div>

            <div v-if="problemsStore.current.current_workaround" class="mt-5 border-t border-[#EFEEF5] pt-5">
              <h2 class="text-sm font-bold text-secondary">{{ t('problems.workaround_label') }}</h2>
              <p class="mt-1.5 text-sm leading-relaxed whitespace-pre-line text-[#6B697A]">{{ problemsStore.current.current_workaround }}</p>
            </div>
          </div>

          <div class="rounded-2xl border border-[#E7E6F0] bg-white p-6">
            <h2 class="mb-3 font-bold text-secondary">{{ t('problems.evidence_label') }}</h2>
            <EvidenceList :evidence="problemsStore.current.evidence" />
          </div>

          <div class="rounded-2xl border border-[#E7E6F0] bg-white p-6">
            <CommentSection :problem="problemsStore.current" />
          </div>
        </div>

        <div v-reveal-stagger class="flex flex-col gap-5">
          <ValidationButtons :problem="problemsStore.current" />
          <BuilderCommitment :problem="problemsStore.current" />
          <SolutionsSection :problem="problemsStore.current" />

          <details class="rounded-2xl border border-[#E7E6F0] bg-white p-5 text-sm">
            <summary class="cursor-pointer text-gray-600">{{ t('problems.report_toggle') }}</summary>
            <form v-if="!reportSent" class="mt-3 flex flex-col gap-2" @submit.prevent="submitReport">
              <select v-model="reportReason" class="border border-gray-300 rounded-md px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-secondary">
                <option value="spam">{{ t('problems.report_reasons.spam') }}</option>
                <option value="duplicate">{{ t('problems.report_reasons.duplicate') }}</option>
                <option value="offensive">{{ t('problems.report_reasons.offensive') }}</option>
                <option value="misleading">{{ t('problems.report_reasons.misleading') }}</option>
                <option value="other">{{ t('problems.report_reasons.other') }}</option>
              </select>
              <textarea
                v-model="reportNote"
                rows="2"
                :placeholder="t('problems.report_note_placeholder')"
                class="border border-gray-300 rounded-md px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-secondary"
              />
              <p v-if="problemsStore.errors.report.reason" class="text-red-600" role="alert">{{ problemsStore.errors.report.reason[0] }}</p>
              <button
                type="submit"
                :disabled="problemsStore.loading.report"
                class="self-start rounded-md bg-gray-900 px-4 py-1.5 text-white hover:bg-gray-800 disabled:opacity-60"
              >
                {{ t('problems.report_submit') }}
              </button>
            </form>
            <p v-else class="mt-2 text-secondary">{{ t('problems.report_sent') }}</p>
          </details>
        </div>
      </div>
    </template>
  </div>
</template>
