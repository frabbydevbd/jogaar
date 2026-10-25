<script setup>
import { canonicalPath } from '~/utils/seo'
import EmptyState from '~/components/ui/EmptyState.vue'

const { t, locale } = useI18n()
const route = useRoute()
const config = useRuntimeConfig()
const commonStore = useCommonStore()

// GET /categories returns a flat, active-only list (no root-only filter
// exists server-side — this phase is frontend-only, so root categories are
// derived client-side via parent_id, per the task's own instruction).
await commonStore.fetchCategories()

const roots = computed(() => commonStore.categories.filter((c) => c.parent_id === null))

function childrenOf(rootId) {
  return commonStore.categories.filter((c) => c.parent_id === rootId)
}

function displayName(item) {
  return locale.value === 'bn' ? item.name_bn || item.name : item.name
}

useSeoMeta({
  title: t('categories.list_title'),
  description: t('seo.categories_description'),
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${canonicalPath(route, [])}` }],
})
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <h1 class="sr-only">{{ t('categories.list_title') }}</h1>
    <p v-if="commonStore.errors.categories" class="text-red-600" role="alert">{{ commonStore.errors.categories }}</p>
    <EmptyState v-else-if="!commonStore.loading.categories && !roots.length" :text="t('categories.none_found')" />

    <div v-else v-reveal-stagger class="grid gap-4 sm:grid-cols-2">
      <div v-for="root in roots" :key="root.id" class="rounded-lg border border-gray-200 p-4">
        <NuxtLink :to="$localePath(`/categories/${root.slug}`)" class="flex items-center gap-2 font-semibold text-gray-900 hover:text-secondary">
          <span v-if="root.icon">{{ root.icon }}</span>
          {{ displayName(root) }}
        </NuxtLink>

        <ul v-if="childrenOf(root.id).length" class="mt-2 flex flex-col gap-1 text-sm text-gray-600">
          <li v-for="child in childrenOf(root.id)" :key="child.id">
            <NuxtLink :to="$localePath(`/categories/${child.slug}`)" class="hover:text-secondary">{{ displayName(child) }}</NuxtLink>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>
