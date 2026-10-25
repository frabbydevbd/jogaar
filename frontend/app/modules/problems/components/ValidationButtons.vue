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

// A local flag, not a store error — writing the login-required message into
// problemsStore.errors.validate left it stuck there even after the user
// logged in, since nothing ever cleared it (a real report: "login korar
// por o need login error ashtese"). A plain component ref can't leak
// across navigations or linger past the login that resolves it.
const authRequired = ref(false)

const hasSignal = (type) => props.problem.my_signals?.includes(type)

async function toggle(signalType) {
  if (!authStore.isAuthenticated) {
    // This app has no route-middleware auth-guard convention yet — see
    // docs/FRONTEND_ROUTES.md.
    authRequired.value = true
    return
  }

  authRequired.value = false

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
  <section v-if="!problem.is_own_problem" class="rounded-2xl border border-[#E7E6F0] bg-white p-5">
    <div class="grid grid-cols-2 gap-2.5">
      <button
        type="button"
        :disabled="problemsStore.loading.validate || problemsStore.loading.retractValidation"
        class="flex flex-col items-center justify-center gap-1 rounded-xl border-2 px-2 py-3 text-center transition disabled:opacity-60"
        :class="hasSignal('have_problem') ? 'border-secondary bg-secondary text-white shadow-sm' : 'border-[#E7E6F0] bg-[#F6F6FA] text-secondary hover:border-secondary/40'"
        @click="toggle('have_problem')"
      >
        <span class="text-xl font-bold leading-none sm:text-2xl">{{ problem.validation_summary?.have_problem ?? 0 }}</span>
        <span class="inline-flex items-center gap-1 text-[11px] font-semibold uppercase leading-tight tracking-normal" :class="hasSignal('have_problem') ? 'text-white/90' : 'text-secondary/60'">
          {{ t('problems.validation.have_problem') }}
        </span>
      </button>
      <button
        type="button"
        :disabled="problemsStore.loading.validate || problemsStore.loading.retractValidation"
        class="flex flex-col items-center justify-center gap-1 rounded-xl border-2 px-2 py-3 text-center transition disabled:opacity-60"
        :class="hasSignal('need_solution') ? 'border-secondary bg-secondary text-white shadow-sm' : 'border-[#E7E6F0] bg-[#F6F6FA] text-secondary hover:border-secondary/40'"
        @click="toggle('need_solution')"
      >
        <span class="text-xl font-bold leading-none sm:text-2xl">{{ problem.validation_summary?.need_solution ?? 0 }}</span>
        <span class="inline-flex items-center gap-1 text-[11px] font-semibold uppercase leading-tight tracking-normal" :class="hasSignal('need_solution') ? 'text-white/90' : 'text-secondary/60'">
          {{ t('problems.validation.need_solution') }}
        </span>
      </button>
      <button
        type="button"
        :disabled="problemsStore.loading.validate || problemsStore.loading.retractValidation"
        class="col-span-2 flex flex-col items-center justify-center gap-1 rounded-xl border-2 px-2 py-3 text-center transition disabled:opacity-60"
        :class="hasSignal('willing_to_pay') ? 'border-secondary bg-secondary text-white shadow-sm' : 'border-[#E7E6F0] bg-[#F6F6FA] text-secondary hover:border-secondary/40'"
        @click="toggle('willing_to_pay')"
      >
        <span class="text-xl font-bold leading-none sm:text-2xl">{{ problem.validation_summary?.willing_to_pay ?? 0 }}</span>
        <span class="inline-flex items-center gap-1 text-[11px] font-semibold uppercase leading-tight tracking-normal" :class="hasSignal('willing_to_pay') ? 'text-white/90' : 'text-secondary/60'">
          {{ t('problems.validation.willing_to_pay') }}
        </span>
      </button>
    </div>

    <form v-if="hasSignal('willing_to_pay')" class="mt-3 flex flex-col gap-2.5 rounded-xl bg-[#F6F6FA] p-3.5 sm:flex-row sm:items-end" @submit.prevent="submitBudget">
      <label class="flex-1 text-xs font-semibold text-secondary/70" for="expected-budget">
        {{ t('problems.validation.budget_label') }}
        <input
          id="expected-budget"
          v-model="budgetInput"
          type="number"
          min="1"
          :placeholder="t('problems.validation.budget_placeholder')"
          class="mt-1 w-full rounded-lg border border-[#D8D7E4] bg-white px-3 py-2 text-sm font-medium text-secondary focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/30"
        />
      </label>
      <button
        type="submit"
        :disabled="problemsStore.loading.updateValidation || !budgetInput"
        class="shrink-0 rounded-lg bg-secondary px-5 py-2 text-sm font-semibold text-white transition hover:bg-secondary/90 disabled:opacity-60"
      >
        {{ t('problems.validation.budget_submit') }}
      </button>
    </form>

    <p v-if="authRequired" class="mt-2 text-sm text-red-600" role="alert">
      {{ t('problems.validation.login_required') }}
      <NuxtLink :to="$localePath(loginLink)" class="underline">{{ t('auth.login_link') }}</NuxtLink>
    </p>
    <p v-else-if="problemsStore.errors.validate.signal_type" class="mt-2 text-sm text-red-600" role="alert">
      {{ problemsStore.errors.validate.signal_type[0] }}
    </p>
  </section>
</template>
