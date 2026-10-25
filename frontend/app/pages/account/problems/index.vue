<script setup>
// See middleware/auth.js — plugins/auth.js already resolved the current
// user before this page rendered.
definePageMeta({ middleware: ['auth'] })

const { t } = useI18n()
const problemsStore = useProblemsStore()

const loading = ref(true)

onMounted(async () => {
  await problemsStore.fetchMyProblems()
  loading.value = false
})

const statusLabel = (status) => t(`problems.statuses.${status}`)
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <div class="flex justify-end mb-6">
      <NuxtLink
        :to="$localePath('/problems/submit')"
        class="rounded-md bg-secondary px-4 py-1.5 text-sm font-medium text-white hover:bg-secondary/90"
      >
        {{ t('problems.submit_button') }}
      </NuxtLink>
    </div>

    <p v-if="loading">…</p>
    <p v-else-if="problemsStore.errors.myList" class="text-red-600" role="alert">{{ problemsStore.errors.myList }}</p>
    <p v-else-if="!problemsStore.myList.length">{{ t('problems.none_submitted') }}</p>

    <ul v-else class="flex flex-col gap-3">
      <li v-for="problem in problemsStore.myList" :key="problem.id">
        <NuxtLink
          :to="$localePath(`/account/problems/${problem.id}`)"
          class="block rounded-lg border border-gray-200 p-4 hover:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary"
        >
          <div class="flex items-center justify-between">
            <span class="font-medium">{{ problem.title || t('problems.untitled') }}</span>
            <span class="text-xs rounded-full bg-gray-100 px-2 py-0.5">{{ statusLabel(problem.status) }}</span>
          </div>
          <p class="mt-1 text-sm text-gray-600 line-clamp-1">{{ problem.raw_submission }}</p>
        </NuxtLink>
      </li>
    </ul>
  </div>
</template>
