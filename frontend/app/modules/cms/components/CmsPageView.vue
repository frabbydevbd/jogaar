<script setup>
const props = defineProps({
  slug: { type: String, required: true },
})

const { t, locale } = useI18n()
const route = useRoute()
const config = useRuntimeConfig()
const cmsStore = useCmsStore()

const result = await cmsStore.fetchPage(props.slug)

if (!result.success) {
  throw createError({ statusCode: 404, statusMessage: t('cms.page_not_found') })
}

const displayTitle = computed(() => (locale.value === 'bn' ? cmsStore.currentPage?.title_bn || cmsStore.currentPage?.title : cmsStore.currentPage?.title))
const displayBody = computed(() => (locale.value === 'bn' ? cmsStore.currentPage?.body_bn || cmsStore.currentPage?.body : cmsStore.currentPage?.body))

useSeoMeta({
  title: () => cmsStore.currentPage?.meta_title || displayTitle.value,
  description: () => cmsStore.currentPage?.meta_description,
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${route.fullPath}` }],
})
</script>

<template>
  <div class="max-w-2xl mx-auto px-4 py-8">
    <template v-if="cmsStore.currentPage">
      <h1 class="text-2xl font-semibold">{{ displayTitle }}</h1>
      <p class="mt-4 whitespace-pre-line">{{ displayBody }}</p>
    </template>
  </div>
</template>
