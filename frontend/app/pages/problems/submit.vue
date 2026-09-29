<script setup>
import SubmitProblemForm from '~/modules/problems/components/SubmitProblemForm.vue'

// See middleware/auth.js — plugins/auth.js already resolved the current
// user before this page rendered.
definePageMeta({ middleware: ['auth'] })

const { t } = useI18n()

useSeoMeta({ title: t('problems.submit_title') })
</script>

<template>
  <div class="max-w-lg mx-auto px-4 py-8">
    <h1 class="text-2xl font-semibold mb-2">{{ t('problems.submit_title') }}</h1>
    <p class="text-sm text-gray-600 mb-6">{{ t('problems.submit_hint') }}</p>

    <SubmitProblemForm />
  </div>
</template>
