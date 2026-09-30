<script setup>
import CmsPageView from '~/modules/cms/components/CmsPageView.vue'

const route = useRoute()
</script>

<template>
  <CmsPageView :slug="route.params.slug" />
</template>
