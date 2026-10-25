<script setup>
// See middleware/auth.js — plugins/auth.js already resolved the current
// user before this page rendered.
definePageMeta({ middleware: ['auth'] })

const { t } = useI18n()
const solutionsStore = useSolutionsStore()

const loading = ref(true)

onMounted(async () => {
  await solutionsStore.fetchMySolutions()
  loading.value = false
})

const statusLabel = (status) => t(`solutions.statuses.${status}`)
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <p v-if="loading">…</p>
    <p v-else-if="solutionsStore.errors.myList" class="text-red-600" role="alert">{{ solutionsStore.errors.myList }}</p>
    <p v-else-if="!solutionsStore.myList.length">{{ t('solutions.none_submitted') }}</p>

    <ul v-else class="flex flex-col gap-3">
      <li v-for="solution in solutionsStore.myList" :key="solution.id">
        <NuxtLink
          :to="$localePath(`/account/solutions/${solution.id}`)"
          class="block rounded-lg border border-gray-200 p-4 hover:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary"
        >
          <div class="flex items-center justify-between">
            <span class="font-medium">{{ solution.title }}</span>
            <span class="text-xs rounded-full bg-gray-100 px-2 py-0.5">{{ statusLabel(solution.status) }}</span>
          </div>
          <p class="mt-1 text-sm text-gray-600 line-clamp-1">{{ t('solutions.for_problem', { title: solution.problem?.title }) }}</p>
        </NuxtLink>
      </li>
    </ul>
  </div>
</template>
