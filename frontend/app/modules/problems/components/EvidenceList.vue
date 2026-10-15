<script setup>
const { t } = useI18n()

defineProps({
  evidence: { type: Array, default: () => [] },
})

function typeLabel(type) {
  return t(`problems.evidence_types.${type}`, type)
}
</script>

<template>
  <ul v-if="evidence.length" class="flex flex-col gap-3">
    <li v-for="item in evidence" :key="item.id" class="rounded-md border border-gray-200 p-3 text-sm">
      <span class="mb-1 inline-block rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">{{ typeLabel(item.type) }}</span>
      <p v-if="item.description" class="whitespace-pre-line">{{ item.description }}</p>
      <a v-if="item.url" :href="item.url" target="_blank" rel="noopener noreferrer" class="block text-secondary hover:underline">{{ item.url }}</a>
      <a v-if="item.file_url" :href="item.file_url" target="_blank" rel="noopener noreferrer" class="mt-2 block">
        <img :src="item.file_url" alt="" class="max-h-48 rounded-md border border-gray-200 object-cover" />
      </a>
    </li>
  </ul>
  <p v-else class="text-sm text-gray-500">No supporting evidence yet.</p>
</template>
