<script setup>
defineProps({
  status: { type: String, required: true },
})
</script>

<template>
  <span
    class="inline-block rounded-full px-2 py-0.5 text-xs"
    :class="status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'"
  >
    {{ status }}
  </span>
</template>
