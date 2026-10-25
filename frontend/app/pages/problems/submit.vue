<script setup>
import SubmitProblemForm from '~/modules/problems/components/SubmitProblemForm.vue'
import BackLink from '~/components/ui/BackLink.vue'
import AppButton from '~/components/ui/AppButton.vue'

// Deliberately no auth middleware: guests can read and fill the form, and
// SubmitProblemForm sends them through /login only when they hit submit
// (their text is kept). The API itself still requires auth.

const { t } = useI18n()
const commonStore = useCommonStore()

await Promise.all([commonStore.fetchCategories(), commonStore.fetchLocations()])

const submitted = ref(null)

function onSubmitted(problem) {
  submitted.value = problem
  if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' })
}

const steps = computed(() => [t('problems.submit_step_1'), t('problems.submit_step_2'), t('problems.submit_step_3'), t('problems.submit_step_4')])

useSeoMeta({ title: t('problems.submit_title') })
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-4 pt-12 pb-8 sm:px-8 sm:pt-16">
   <div class="mx-auto max-w-2xl">
    <BackLink :to="$localePath('/problems')">{{ t('problems.list_title') }}</BackLink>

    <!-- Success state — replaces the form in place, no redirect. -->
    <div v-if="submitted" v-reveal class="rounded-2xl border border-[#E7E6F0] bg-white p-6 sm:p-8" role="status">
      <div class="flex h-12 w-12 items-center justify-center rounded-full bg-primary/15 text-secondary">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12" /></svg>
      </div>
      <h1 class="mt-4 text-[22px] font-bold text-secondary">{{ t('problems.submit_success_title') }}</h1>
      <p class="mt-1.5 text-sm text-[#6B697A]">{{ t('problems.submit_success_body') }}</p>

      <div class="mt-4 rounded-xl bg-[#F6F6FA] p-4">
        <p class="font-semibold text-secondary">{{ submitted.title }}</p>
        <span class="mt-2 inline-flex rounded-lg bg-secondary/8 px-2.5 py-1 text-[11px] font-bold tracking-wide text-secondary uppercase">{{ t(`problems.statuses.${submitted.status}`) }}</span>
      </div>

      <div class="mt-6 flex flex-wrap gap-3">
        <AppButton :to="$localePath(`/account/problems/${submitted.id}`)" variant="dark">{{ t('problems.submit_success_add_evidence') }}</AppButton>
        <button
          type="button"
          class="rounded-full border border-[#E7E6F0] bg-white px-5 py-2.5 text-sm font-semibold text-secondary hover:border-secondary/40 focus:outline-none focus:ring-2 focus:ring-secondary"
          @click="submitted = null"
        >
          {{ t('problems.submit_success_another') }}
        </button>
        <NuxtLink :to="$localePath('/problems')" class="self-center px-2 text-sm font-semibold text-secondary hover:underline">
          {{ t('problems.submit_success_browse') }}
        </NuxtLink>
      </div>
    </div>

    <div v-else v-reveal class="rounded-2xl border border-[#E7E6F0] bg-white p-6 sm:p-8">
      <h1 class="text-[22px] font-bold text-secondary">{{ t('problems.submit_title') }}</h1>
      <p class="mt-1.5 text-sm text-[#6B697A]">{{ t('problems.submit_hint') }}</p>

      <ol class="mt-4 flex flex-col gap-1.5 text-xs text-[#6B697A] sm:flex-row sm:flex-wrap sm:gap-x-4 sm:gap-y-1.5">
        <li v-for="(step, index) in steps" :key="index" class="flex items-center gap-2">
          <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-secondary/8 text-[11px] font-bold text-secondary">{{ index + 1 }}</span>
          {{ step }}
        </li>
      </ol>

      <div class="mt-6 border-t border-[#EFEEF5] pt-6">
        <SubmitProblemForm @submitted="onSubmitted" />
      </div>
    </div>
   </div>
  </div>
</template>
