<script setup>
/**
 * The small rounded eyebrow label used above a section heading
 * ("● How it Works", "● FAQ") throughout this redesign. Decorative only
 * (the dot has no state to convey) — purely a text label, so it stays a
 * `<span>`, never a `<button>`.
 */
</script>

<template>
  <span class="inline-flex items-center gap-2 rounded-full bg-[#E7F8FA] px-4 py-[7px] text-[13px] font-semibold text-primary">
    <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
    <slot />
  </span>
</template>
