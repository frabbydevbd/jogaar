<script setup>
defineProps({
  meta: { type: Object, required: true },
})

const emit = defineEmits(['change'])
</script>

<template>
  <div v-if="meta.last_page > 1" class="flex items-center gap-4 mt-4 text-sm">
    <button
      type="button"
      :disabled="meta.current_page <= 1"
      class="rounded-md border border-gray-300 px-3 py-1 disabled:opacity-50 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500"
      @click="emit('change', meta.current_page - 1)"
    >
      Previous
    </button>
    <span>Page {{ meta.current_page }} of {{ meta.last_page }}</span>
    <button
      type="button"
      :disabled="meta.current_page >= meta.last_page"
      class="rounded-md border border-gray-300 px-3 py-1 disabled:opacity-50 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500"
      @click="emit('change', meta.current_page + 1)"
    >
      Next
    </button>
  </div>
</template>
