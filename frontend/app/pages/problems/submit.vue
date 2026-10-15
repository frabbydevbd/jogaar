<script setup>
import SubmitProblemForm from '~/modules/problems/components/SubmitProblemForm.vue'
import BackLink from '~/components/ui/BackLink.vue'

// See middleware/auth.js — plugins/auth.js already resolved the current
// user before this page rendered.
definePageMeta({ middleware: ['auth'] })

const { t } = useI18n()

useSeoMeta({ title: t('problems.submit_title') })
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
   <div class="mx-auto max-w-lg">
    <BackLink to="/problems">{{ t('problems.list_title') }}</BackLink>

    <div v-reveal class="rounded-2xl border border-[#E7E6F0] bg-white p-6">
      <h1 class="text-[22px] font-bold text-secondary">{{ t('problems.submit_title') }}</h1>
      <p class="mt-1.5 text-sm text-[#6B697A]">{{ t('problems.submit_hint') }}</p>

      <div class="mt-5">
        <SubmitProblemForm />
      </div>
    </div>
   </div>
  </div>
</template>
