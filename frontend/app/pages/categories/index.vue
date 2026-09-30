<script setup>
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
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${route.fullPath}` }],
})
</script>

<template>
  <div class="max-w-4xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-semibold mb-6">{{ t('categories.list_title') }}</h1>

    <p v-if="commonStore.errors.categories" class="text-red-600" role="alert">{{ commonStore.errors.categories }}</p>
    <p v-else-if="!commonStore.loading.categories && !roots.length">{{ t('categories.none_found') }}</p>

    <div v-else class="grid gap-4 sm:grid-cols-2">
      <div v-for="root in roots" :key="root.id" class="rounded-lg border border-gray-200 p-4">
        <NuxtLink :to="`/categories/${root.slug}`" class="flex items-center gap-2 font-semibold text-gray-900 hover:text-emerald-700">
          <span v-if="root.icon">{{ root.icon }}</span>
          {{ displayName(root) }}
        </NuxtLink>

        <ul v-if="childrenOf(root.id).length" class="mt-2 flex flex-col gap-1 text-sm text-gray-600">
          <li v-for="child in childrenOf(root.id)" :key="child.id">
            <NuxtLink :to="`/categories/${child.slug}`" class="hover:text-emerald-700">{{ displayName(child) }}</NuxtLink>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>
