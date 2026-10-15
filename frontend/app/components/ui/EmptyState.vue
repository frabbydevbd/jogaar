<script setup>
/**
 * The "nothing here" state for any list/grid page (problems, solutions,
 * builders, categories, ...) — a centered icon + message, replacing a
 * bare line of text.
 */
defineProps({
  text: { type: String, required: true },
})
</script>

<template>
  <div class="flex flex-col items-center gap-4 py-20 text-center">
    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="text-secondary/25" aria-hidden="true">
      <polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline>
      <path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path>
    </svg>
    <p class="text-sm text-[#6B697A]">{{ text }}</p>
  </div>
</template>
