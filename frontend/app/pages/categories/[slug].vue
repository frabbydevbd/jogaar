<script setup>
import { breadcrumbJsonLd, jsonLdScript, seoDescription } from '~/utils/seo'
import Pagination from '~/components/ui/Pagination.vue'
import ProblemCard from '~/modules/problems/components/ProblemCard.vue'
import BackLink from '~/components/ui/BackLink.vue'

const { t, locale } = useI18n()
const route = useRoute()
const router = useRouter()
const config = useRuntimeConfig()
const commonStore = useCommonStore()
const problemsStore = useProblemsStore()

const result = await commonStore.fetchCategoryBySlug(route.params.slug)

if (!result.success) {
  throw createError({ statusCode: 404, statusMessage: t('categories.not_found') })
}

const page = ref(Number(route.query.page) || 1)

// category_id is hierarchy-inclusive server-side (ProblemService::
// resolveCategoryIds() — a root category's problem list already includes
// its subcategories' problems) — not re-derived client-side here.
await problemsStore.fetchProblems({ category_id: commonStore.currentCategory.id, page: page.value })

function goToPage(newPage) {
  page.value = newPage
  router.push({ query: { page: newPage } })
  problemsStore.fetchProblems({ category_id: commonStore.currentCategory.id, page: newPage })
}

function displayName(item) {
  return locale.value === 'bn' ? item.name_bn || item.name : item.name
}

function displayDescription(item) {
  return locale.value === 'bn' ? item.description_bn || item.description : item.description
}

const localePath = useLocalePath()

// "Healthcare" exists as both a category and an industry — the type in the
// title keeps the two pages' titles distinct. The admin's own description
// wins when there is one; otherwise a generated, page-specific one.
useSeoMeta({
  title: () => t('seo.category_title', { name: displayName(commonStore.currentCategory) }),
  description: () => seoDescription(displayDescription(commonStore.currentCategory), t('seo.category_description', { name: displayName(commonStore.currentCategory) })),
})

useHead({
  script: () => [
    jsonLdScript('breadcrumbs', breadcrumbJsonLd(config.public.siteUrl, [
      { name: t('nav.site_name'), path: localePath('/') },
      { name: t('categories.list_title'), path: localePath('/categories') },
      commonStore.currentCategory?.parent && { name: displayName(commonStore.currentCategory.parent), path: localePath(`/categories/${commonStore.currentCategory.parent.slug}`) },
      { name: displayName(commonStore.currentCategory), path: route.path },
    ])),
  ],
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${route.path}` }],
})
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <template v-if="commonStore.currentCategory">
      <BackLink v-if="commonStore.currentCategory.parent" :to="$localePath(`/categories/${commonStore.currentCategory.parent.slug}`)">{{ displayName(commonStore.currentCategory.parent) }}</BackLink>

      <h1 class="text-2xl font-semibold flex items-center gap-2">
        <span v-if="commonStore.currentCategory.icon">{{ commonStore.currentCategory.icon }}</span>
        {{ displayName(commonStore.currentCategory) }}
      </h1>

      <p v-if="displayDescription(commonStore.currentCategory)" class="mt-2 text-gray-600">
        {{ displayDescription(commonStore.currentCategory) }}
      </p>

      <div v-if="commonStore.currentCategory.children?.length" class="mt-4 flex flex-wrap gap-2">
        <NuxtLink
          v-for="child in commonStore.currentCategory.children"
          :key="child.id"
          :to="$localePath(`/categories/${child.slug}`)"
          class="rounded-full bg-gray-100 px-3 py-1 text-sm text-gray-700 hover:bg-secondary/10 hover:text-secondary"
        >
          {{ displayName(child) }}
        </NuxtLink>
      </div>

      <h2 class="mt-8 mb-4 text-lg font-semibold">{{ t('categories.problems_heading') }}</h2>

      <p v-if="problemsStore.errors.list" class="text-red-600" role="alert">{{ problemsStore.errors.list }}</p>
      <p v-else-if="!problemsStore.loading.list && !problemsStore.list.length">{{ t('problems.none_found') }}</p>

      <div v-else class="grid gap-4">
        <ProblemCard v-for="problem in problemsStore.list" :key="problem.id" :problem="problem" />
      </div>

      <Pagination v-if="problemsStore.meta" :meta="problemsStore.meta" @change="goToPage" />
    </template>
  </div>
</template>
