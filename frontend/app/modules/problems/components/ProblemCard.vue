<script setup>
defineProps({
  problem: { type: Object, required: true },
})
</script>

<template>
  <NuxtLink
    :to="`/problems/${problem.slug}`"
    class="block rounded-lg border border-gray-200 p-4 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500"
  >
    <h3 class="font-semibold text-gray-900">{{ problem.title }}</h3>
    <p v-if="problem.description" class="mt-1 text-sm text-gray-600 line-clamp-2">{{ problem.description }}</p>
    <div class="mt-2 flex flex-wrap gap-2 text-xs text-gray-500">
      <span v-if="problem.category" class="rounded-full bg-gray-100 px-2 py-0.5">{{ problem.category.name }}</span>
      <span v-if="problem.industry" class="rounded-full bg-gray-100 px-2 py-0.5">{{ problem.industry.name }}</span>
      <span v-if="problem.location" class="rounded-full bg-gray-100 px-2 py-0.5">{{ problem.location.name }}</span>
    </div>
  </NuxtLink>
</template>
