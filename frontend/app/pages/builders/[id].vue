<script setup>
import ProblemCard from '~/modules/problems/components/ProblemCard.vue'

const { t } = useI18n()
const route = useRoute()
const config = useRuntimeConfig()
const buildersStore = useBuildersStore()

const result = await buildersStore.fetchBuilder(route.params.id)

if (!result.success) {
  throw createError({ statusCode: 404, statusMessage: t('builders.not_found') })
}

useSeoMeta({
  title: () => buildersStore.current?.name,
})

useHead({
  link: [{ rel: 'canonical', href: () => `${config.public.siteUrl}/builders/${route.params.id}` }],
})
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <template v-if="buildersStore.current">
      <h1 class="text-2xl font-semibold">{{ buildersStore.current.name }}</h1>
      <p class="mt-1 text-sm text-gray-600">
        {{ t('builders.commitment_count', { count: buildersStore.current.commitment_count }) }}
      </p>

      <h2 class="mt-8 mb-4 text-lg font-semibold">{{ t('builders.published_problems_heading') }}</h2>

      <p v-if="!buildersStore.current.problems.length" class="text-sm text-gray-500">
        {{ t('builders.no_published_problems') }}
      </p>

      <div v-else class="grid gap-4">
        <ProblemCard v-for="problem in buildersStore.current.problems" :key="problem.id" :problem="problem" />
      </div>
    </template>
  </div>
</template>
