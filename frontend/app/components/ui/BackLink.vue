<script setup>
/**
 * The "go back up" navigation link used at the top of detail/edit pages
 * (problem/solution detail, account problem/solution edit, category/
 * location parent) — a small button instead of a bare underlined text
 * link, with its own breathing room above the page's main content.
 */
defineProps({
  to: { type: [String, Object], required: true },
})
</script>

<template>
  <NuxtLink
    :to="to"
    class="mb-6 inline-flex items-center gap-1.5 rounded-full border border-[#E7E6F0] bg-white px-3.5 py-1.5 text-sm font-medium text-secondary transition hover:border-secondary/40 hover:bg-secondary/5 focus:outline-none focus:ring-2 focus:ring-secondary"
  >
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
    <slot />
  </NuxtLink>
</template>
