<script setup>
defineProps({
  builders: { type: Array, default: () => [] },
  builderCount: { type: Number, default: 0 },
})
</script>

<template>
  <section>
    <h2 class="font-semibold mb-2">Builders</h2>
    <p class="mb-2 text-sm text-gray-500">Total: {{ builderCount }}</p>

    <p v-if="!builders.length" class="text-sm text-gray-500">No builders yet.</p>
    <ul v-else class="flex flex-col gap-2 text-sm">
      <li v-for="builder in builders" :key="builder.id" class="rounded-md border border-gray-200 p-2">
        <span class="font-medium">{{ builder.name }}</span>
        <p v-if="builder.note" class="mt-1 text-gray-600">Note: {{ builder.note }}</p>
      </li>
    </ul>
  </section>
</template>
