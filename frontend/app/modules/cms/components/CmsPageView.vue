<script setup>
import { canonicalPath, seoDescription } from '~/utils/seo'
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

// meta_title/meta_description are English-only admin fields, so the Bangla
// page uses its own Bangla title and the opening of its Bangla body text.
const isBn = computed(() => locale.value === 'bn')
const plainText = (html) => String(html || '').replace(/<[^>]+>/g, ' ').replace(/&nbsp;/g, ' ')

useSeoMeta({
  title: () => (isBn.value ? displayTitle.value : cmsStore.currentPage?.meta_title || displayTitle.value),
  description: () => seoDescription(
    isBn.value ? plainText(displayBody.value) : cmsStore.currentPage?.meta_description || plainText(displayBody.value),
    t('home.hero_subtitle'),
  ),
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}${canonicalPath(route)}` }],
})
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
   <div v-reveal class="max-w-2xl mx-auto">
    <template v-if="cmsStore.currentPage">
      <h1 class="text-[32px] font-bold text-secondary">{{ displayTitle }}</h1>
      <!-- Body is CKEditor-authored HTML (see admin's CmsPageForm.vue /
           components/ui/RichTextEditor.vue) — rendered as markup, not
           escaped text. `.ck-content` is CKEditor's own content-styling
           class, matching the editing view exactly (see main.css for the
           typography rules this needs). Safe to v-html: the backend
           allowlist-sanitizes it on every write (CmsHtmlSanitizer), so
           even a compromised admin account can't store script here. -->
      <div class="ck-content mt-6 text-base leading-relaxed text-[#42414E]" v-html="displayBody"></div>
    </template>
   </div>
  </div>
</template>
