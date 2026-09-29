<script setup>
defineProps({
  rawSubmission: { type: String, required: true },
})
</script>

<template>
  <section class="rounded-md bg-gray-50 p-3">
    <h2 class="font-semibold mb-1">Raw Submission</h2>
    <p class="text-xs text-gray-500 mb-2">Exactly what the user wrote — never edited by AI or admin.</p>
    <p class="whitespace-pre-line text-sm">{{ rawSubmission }}</p>
  </section>
</template>
