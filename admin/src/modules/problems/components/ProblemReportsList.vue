<script setup>
defineProps({
  reports: { type: Array, default: () => [] },
})
</script>

<template>
  <section>
    <h2 class="font-semibold mb-2">Reports</h2>
    <p v-if="!reports.length" class="text-sm text-gray-500">No reports filed against this problem.</p>
    <ul v-else class="flex flex-col gap-2 text-sm">
      <li v-for="report in reports" :key="report.id" class="rounded-md border border-gray-200 p-2">
        <div class="flex items-center gap-2">
          <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs">{{ report.reason }}</span>
          <span class="text-xs text-gray-500">{{ report.status }}</span>
        </div>
        <p v-if="report.note" class="mt-1">{{ report.note }}</p>
      </li>
    </ul>
    <RouterLink to="/problem-reports" class="mt-2 inline-block text-xs text-emerald-700 hover:underline">Manage in the reports queue &rarr;</RouterLink>
  </section>
</template>
