<script setup>
/**
 * Structured Solution signals — interested/would_use/used/would_pay. Visual
 * and interaction parity with ValidationButtons.vue (toggle buttons,
 * aggregate counts, disabled-while-loading, inline login-required message).
 * See docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §5/§10.
 */
const { t } = useI18n()
const route = useRoute()
const authStore = useAuthStore()
const solutionsStore = useSolutionsStore()

const props = defineProps({
  solution: { type: Object, required: true },
})

const priceInput = ref('')
const loginLink = computed(() => `/login?redirect=${encodeURIComponent(route.fullPath)}`)

// The public Solution API has no is_own_solution-style field (unlike
// Problem) — both ids used here are already public (solution.user.id is
// shown to every viewer; authStore.user.id is the viewer's own session),
// so this is a plain, non-security-sensitive UX hide. The real block is
// already server-side (403 on self-signal, SolutionSignalService::create()).
const isOwner = computed(() => !!authStore.user && !!props.solution.user && authStore.user.id === props.solution.user.id)

const hasSignal = (type) => props.solution.my_signals?.includes(type)

async function toggle(signalType) {
  if (!authStore.isAuthenticated) {
    solutionsStore.errors.signal = { auth: [t('solutions.signals.login_required')] }
    return
  }

  if (hasSignal(signalType)) {
    await solutionsStore.retractSignal(props.solution.id, signalType)
  } else {
    await solutionsStore.addSignal(props.solution.id, signalType)
  }
}

async function submitPrice() {
  const price = priceInput.value ? Number(priceInput.value) : null
  await solutionsStore.updateSignal(props.solution.id, 'would_pay', price)
  priceInput.value = ''
}
</script>

<template>
  <section v-if="!isOwner" class="rounded-md border border-gray-200 p-3">
    <dl class="mb-3 flex flex-wrap gap-4 text-sm">
      <div>
        <dt class="text-gray-500">{{ t('solutions.signals.interested') }}</dt>
        <dd class="font-semibold">{{ solution.signal_summary?.interested ?? 0 }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">{{ t('solutions.signals.would_use') }}</dt>
        <dd class="font-semibold">{{ solution.signal_summary?.would_use ?? 0 }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">{{ t('solutions.signals.used') }}</dt>
        <dd class="font-semibold">{{ solution.signal_summary?.used ?? 0 }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">{{ t('solutions.signals.would_pay') }}</dt>
        <dd class="font-semibold">{{ solution.signal_summary?.would_pay ?? 0 }}</dd>
      </div>
    </dl>

    <div class="flex flex-wrap gap-2">
      <button
        type="button"
        :disabled="solutionsStore.loading.signal || solutionsStore.loading.retractSignal"
        class="rounded-md border px-3 py-1.5 text-sm font-medium disabled:opacity-60"
        :class="hasSignal('interested') ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-gray-300 text-gray-700 hover:border-emerald-500'"
        @click="toggle('interested')"
      >
        {{ t('solutions.signals.interested_button') }}
      </button>
      <button
        type="button"
        :disabled="solutionsStore.loading.signal || solutionsStore.loading.retractSignal"
        class="rounded-md border px-3 py-1.5 text-sm font-medium disabled:opacity-60"
        :class="hasSignal('would_use') ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-gray-300 text-gray-700 hover:border-emerald-500'"
        @click="toggle('would_use')"
      >
        {{ t('solutions.signals.would_use_button') }}
      </button>
      <button
        type="button"
        :disabled="solutionsStore.loading.signal || solutionsStore.loading.retractSignal"
        class="rounded-md border px-3 py-1.5 text-sm font-medium disabled:opacity-60"
        :class="hasSignal('used') ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-gray-300 text-gray-700 hover:border-emerald-500'"
        @click="toggle('used')"
      >
        {{ t('solutions.signals.used_button') }}
      </button>
      <button
        type="button"
        :disabled="solutionsStore.loading.signal || solutionsStore.loading.retractSignal"
        class="rounded-md border px-3 py-1.5 text-sm font-medium disabled:opacity-60"
        :class="hasSignal('would_pay') ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-gray-300 text-gray-700 hover:border-emerald-500'"
        @click="toggle('would_pay')"
      >
        {{ t('solutions.signals.would_pay_button') }}
      </button>
    </div>

    <form v-if="hasSignal('would_pay')" class="mt-2 flex items-center gap-2" @submit.prevent="submitPrice">
      <label class="text-sm text-gray-600" for="expected-price">{{ t('solutions.signals.price_label') }}</label>
      <input
        id="expected-price"
        v-model="priceInput"
        type="number"
        min="1"
        :placeholder="t('solutions.signals.price_placeholder')"
        class="w-28 border border-gray-300 rounded-md px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />
      <button
        type="submit"
        :disabled="solutionsStore.loading.updateSignal || !priceInput"
        class="rounded-md bg-gray-900 px-3 py-1 text-sm text-white hover:bg-gray-800 disabled:opacity-60"
      >
        {{ t('solutions.signals.price_submit') }}
      </button>
    </form>

    <p v-if="solutionsStore.errors.signal.auth" class="mt-2 text-sm text-red-600" role="alert">
      {{ solutionsStore.errors.signal.auth[0] }}
      <NuxtLink :to="loginLink" class="underline">{{ t('auth.login_link') }}</NuxtLink>
    </p>
    <p v-else-if="solutionsStore.errors.signal.signal_type" class="mt-2 text-sm text-red-600" role="alert">
      {{ solutionsStore.errors.signal.signal_type[0] }}
    </p>
    <p v-if="solutionsStore.errors.updateSignal.expected_price" class="mt-2 text-sm text-red-600" role="alert">
      {{ solutionsStore.errors.updateSignal.expected_price[0] }}
    </p>
  </section>
</template>
