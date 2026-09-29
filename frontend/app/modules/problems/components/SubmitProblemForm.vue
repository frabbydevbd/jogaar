<script setup>
const { t } = useI18n()
const problemsStore = useProblemsStore()
const router = useRouter()

const rawSubmission = ref('')

async function submit() {
  const result = await problemsStore.submitProblem(rawSubmission.value)
  if (result.success) router.push(`/account/problems/${result.data.id}`)
}
</script>

<template>
  <form class="flex flex-col gap-3" @submit.prevent="submit">
    <label class="flex flex-col gap-1 text-sm font-semibold" for="raw-submission">
      {{ t('problems.submit_label') }}
      <textarea
        id="raw-submission"
        v-model="rawSubmission"
        rows="6"
        required
        minlength="10"
        :placeholder="t('problems.submit_placeholder')"
        class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />
    </label>
    <p v-if="problemsStore.errors.submit.raw_submission" class="text-red-600 text-sm" role="alert">
      {{ problemsStore.errors.submit.raw_submission[0] }}
    </p>

    <button
      type="submit"
      :disabled="problemsStore.loading.submit"
      class="self-start rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
    >
      {{ problemsStore.loading.submit ? t('problems.submitting') : t('problems.submit_button') }}
    </button>
  </form>
</template>
