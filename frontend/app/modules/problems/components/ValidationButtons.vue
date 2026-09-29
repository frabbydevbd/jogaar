<script setup>
const { t } = useI18n()
const route = useRoute()
const authStore = useAuthStore()
const problemsStore = useProblemsStore()

const props = defineProps({
  problem: { type: Object, required: true },
})

const budgetInput = ref('')
const loginLink = computed(() => `/login?redirect=${encodeURIComponent(route.fullPath)}`)

const hasSignal = (type) => props.problem.my_signals?.includes(type)

async function toggle(signalType) {
  if (!authStore.isAuthenticated) {
    // This app has no route-middleware auth-guard convention yet (see
    // docs/FRONTEND_ROUTES.md) — pages/problems/submit.vue's own
    // login-required message is the existing pattern; the simplest
    // consistent behavior here is the same inline message rather than a
    // new redirect-to-login mechanism.
    problemsStore.errors.validate = { auth: [t('problems.validation.login_required')] }
    return
  }

  if (hasSignal(signalType)) {
    await problemsStore.retractValidation(props.problem.id, signalType)
  } else {
    await problemsStore.validate(props.problem.id, signalType)
  }
}

async function submitBudget() {
  const budget = budgetInput.value ? Number(budgetInput.value) : null
  await problemsStore.updateValidationBudget(props.problem.id, budget)
  budgetInput.value = ''
}
</script>

<template>
  <section v-if="!problem.is_own_problem" class="rounded-md border border-gray-200 p-3">
    <dl class="mb-3 flex flex-wrap gap-4 text-sm">
      <div>
        <dt class="text-gray-500">{{ t('problems.validation.have_problem') }}</dt>
        <dd class="font-semibold">{{ problem.validation_summary?.have_problem ?? 0 }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">{{ t('problems.validation.need_solution') }}</dt>
        <dd class="font-semibold">{{ problem.validation_summary?.need_solution ?? 0 }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">{{ t('problems.validation.willing_to_pay') }}</dt>
        <dd class="font-semibold">{{ problem.validation_summary?.willing_to_pay ?? 0 }}</dd>
      </div>
    </dl>

    <div class="flex flex-wrap gap-2">
      <button
        type="button"
        :disabled="problemsStore.loading.validate || problemsStore.loading.retractValidation"
        class="rounded-md border px-3 py-1.5 text-sm font-medium disabled:opacity-60"
        :class="hasSignal('have_problem') ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-gray-300 text-gray-700 hover:border-emerald-500'"
        @click="toggle('have_problem')"
      >
        {{ t('problems.validation.have_problem') }}
      </button>
      <button
        type="button"
        :disabled="problemsStore.loading.validate || problemsStore.loading.retractValidation"
        class="rounded-md border px-3 py-1.5 text-sm font-medium disabled:opacity-60"
        :class="hasSignal('need_solution') ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-gray-300 text-gray-700 hover:border-emerald-500'"
        @click="toggle('need_solution')"
      >
        {{ t('problems.validation.need_solution') }}
      </button>
      <button
        type="button"
        :disabled="problemsStore.loading.validate || problemsStore.loading.retractValidation"
        class="rounded-md border px-3 py-1.5 text-sm font-medium disabled:opacity-60"
        :class="hasSignal('willing_to_pay') ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-gray-300 text-gray-700 hover:border-emerald-500'"
        @click="toggle('willing_to_pay')"
      >
        {{ t('problems.validation.willing_to_pay') }}
      </button>
    </div>

    <form v-if="hasSignal('willing_to_pay')" class="mt-2 flex items-center gap-2" @submit.prevent="submitBudget">
      <label class="text-sm text-gray-600" for="expected-budget">{{ t('problems.validation.budget_label') }}</label>
      <input
        id="expected-budget"
        v-model="budgetInput"
        type="number"
        min="1"
        :placeholder="t('problems.validation.budget_placeholder')"
        class="w-28 border border-gray-300 rounded-md px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />
      <button
        type="submit"
        :disabled="problemsStore.loading.updateValidation || !budgetInput"
        class="rounded-md bg-gray-900 px-3 py-1 text-sm text-white hover:bg-gray-800 disabled:opacity-60"
      >
        {{ t('problems.validation.budget_submit') }}
      </button>
    </form>

    <p v-if="problemsStore.errors.validate.auth" class="mt-2 text-sm text-red-600" role="alert">
      {{ problemsStore.errors.validate.auth[0] }}
      <NuxtLink :to="loginLink" class="underline">{{ t('auth.login_link') }}</NuxtLink>
    </p>
    <p v-else-if="problemsStore.errors.validate.signal_type" class="mt-2 text-sm text-red-600" role="alert">
      {{ problemsStore.errors.validate.signal_type[0] }}
    </p>
  </section>
</template>
