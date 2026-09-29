<script setup>
defineProps({
  evidence: { type: Array, default: () => [] },
})
</script>

<template>
  <ul v-if="evidence.length" class="flex flex-col gap-3">
    <li v-for="item in evidence" :key="item.id" class="rounded-md border border-gray-200 p-3 text-sm">
      <span class="mb-1 inline-block rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">{{ item.type }}</span>
      <p v-if="item.description">{{ item.description }}</p>
      <a v-if="item.url" :href="item.url" target="_blank" rel="noopener" class="text-emerald-700 hover:underline">{{ item.url }}</a>
      <a v-if="item.file_url" :href="item.file_url" target="_blank" rel="noopener" class="text-emerald-700 hover:underline">View file</a>
    </li>
  </ul>
  <p v-else class="text-sm text-gray-500">No supporting evidence yet.</p>
</template>
