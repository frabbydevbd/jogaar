<script setup>
import BuilderCommitment from '~/modules/problems/components/BuilderCommitment.vue'
import EvidenceList from '~/modules/problems/components/EvidenceList.vue'
import ValidationButtons from '~/modules/problems/components/ValidationButtons.vue'
import SolutionsSection from '~/modules/solutions/components/SolutionsSection.vue'

const { t } = useI18n()
const route = useRoute()
const problemsStore = useProblemsStore()

const result = await problemsStore.fetchProblem(route.params.slug)

if (!result.success) {
  throw createError({ statusCode: 404, statusMessage: t('problems.not_found') })
}

useSeoMeta({
  title: () => problemsStore.current?.title,
  description: () => problemsStore.current?.description,
})

const reportReason = ref('spam')
const reportNote = ref('')
const reportSent = ref(false)

async function submitReport() {
  const result = await problemsStore.reportProblem(problemsStore.current.id, {
    reason: reportReason.value,
    note: reportNote.value,
  })
  if (result.success) reportSent.value = true
}
</script>

<template>
  <div class="max-w-2xl mx-auto px-4 py-8">
    <template v-if="problemsStore.current">
      <h1 class="text-2xl font-semibold">{{ problemsStore.current.title }}</h1>
      <div class="mt-2 flex flex-wrap gap-2 text-xs text-gray-500">
        <span v-if="problemsStore.current.category" class="rounded-full bg-gray-100 px-2 py-0.5">{{ problemsStore.current.category.name }}</span>
        <span v-if="problemsStore.current.industry" class="rounded-full bg-gray-100 px-2 py-0.5">{{ problemsStore.current.industry.name }}</span>
        <span v-if="problemsStore.current.location" class="rounded-full bg-gray-100 px-2 py-0.5">{{ problemsStore.current.location.name }}</span>
      </div>

      <div class="mt-4">
        <ValidationButtons :problem="problemsStore.current" />
      </div>

      <div class="mt-4">
        <BuilderCommitment :problem="problemsStore.current" />
      </div>

      <div class="mt-4">
        <SolutionsSection :problem="problemsStore.current" />
      </div>

      <p class="mt-4 whitespace-pre-line">{{ problemsStore.current.description }}</p>

      <div v-if="problemsStore.current.current_workaround" class="mt-4">
        <h2 class="font-semibold">{{ t('problems.workaround_label') }}</h2>
        <p class="whitespace-pre-line">{{ problemsStore.current.current_workaround }}</p>
      </div>

      <div class="mt-6">
        <h2 class="font-semibold mb-2">{{ t('problems.evidence_label') }}</h2>
        <EvidenceList :evidence="problemsStore.current.evidence" />
      </div>

      <details class="mt-8 text-sm">
        <summary class="cursor-pointer text-gray-600">{{ t('problems.report_toggle') }}</summary>
        <form v-if="!reportSent" class="mt-2 flex flex-col gap-2 max-w-sm" @submit.prevent="submitReport">
          <select v-model="reportReason" class="border border-gray-300 rounded-md px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="spam">{{ t('problems.report_reasons.spam') }}</option>
            <option value="duplicate">{{ t('problems.report_reasons.duplicate') }}</option>
            <option value="offensive">{{ t('problems.report_reasons.offensive') }}</option>
            <option value="misleading">{{ t('problems.report_reasons.misleading') }}</option>
            <option value="other">{{ t('problems.report_reasons.other') }}</option>
          </select>
          <textarea
            v-model="reportNote"
            rows="2"
            :placeholder="t('problems.report_note_placeholder')"
            class="border border-gray-300 rounded-md px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-emerald-500"
          />
          <p v-if="problemsStore.errors.report.reason" class="text-red-600" role="alert">{{ problemsStore.errors.report.reason[0] }}</p>
          <button
            type="submit"
            :disabled="problemsStore.loading.report"
            class="self-start rounded-md bg-gray-900 px-4 py-1.5 text-white hover:bg-gray-800 disabled:opacity-60"
          >
            {{ t('problems.report_submit') }}
          </button>
        </form>
        <p v-else class="mt-2 text-emerald-700">{{ t('problems.report_sent') }}</p>
      </details>
    </template>
  </div>
</template>
