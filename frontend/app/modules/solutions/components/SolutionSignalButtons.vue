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

// A local flag, not a store error — writing the login-required message into
// solutionsStore.errors.signal left it stuck there even after the user
// logged in, since nothing ever cleared it (a real report: "login korar
// por o need login error ashtese"). A plain component ref can't leak
// across navigations or linger past the login that resolves it.
const authRequired = ref(false)

async function toggle(signalType) {
  if (!authStore.isAuthenticated) {
    authRequired.value = true
    return
  }

  authRequired.value = false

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
  <section v-if="!isOwner" class="rounded-2xl border border-[#E7E6F0] bg-white p-5">
    <div class="grid grid-cols-2 gap-2.5">
      <button
        type="button"
        :disabled="solutionsStore.loading.signal || solutionsStore.loading.retractSignal"
        class="flex flex-col items-center justify-center gap-1 rounded-xl border-2 px-2 py-3 text-center transition disabled:opacity-60"
        :class="hasSignal('interested') ? 'border-secondary bg-secondary text-white shadow-sm' : 'border-[#E7E6F0] bg-[#F6F6FA] text-secondary hover:border-secondary/40'"
        @click="toggle('interested')"
      >
        <span class="text-xl font-bold leading-none sm:text-2xl">{{ solution.signal_summary?.interested ?? 0 }}</span>
        <span class="inline-flex items-center gap-1 text-[11px] font-semibold uppercase leading-tight tracking-normal" :class="hasSignal('interested') ? 'text-white/90' : 'text-secondary/60'">
          {{ t('solutions.signals.interested_button') }}
        </span>
      </button>
      <button
        type="button"
        :disabled="solutionsStore.loading.signal || solutionsStore.loading.retractSignal"
        class="flex flex-col items-center justify-center gap-1 rounded-xl border-2 px-2 py-3 text-center transition disabled:opacity-60"
        :class="hasSignal('would_use') ? 'border-secondary bg-secondary text-white shadow-sm' : 'border-[#E7E6F0] bg-[#F6F6FA] text-secondary hover:border-secondary/40'"
        @click="toggle('would_use')"
      >
        <span class="text-xl font-bold leading-none sm:text-2xl">{{ solution.signal_summary?.would_use ?? 0 }}</span>
        <span class="inline-flex items-center gap-1 text-[11px] font-semibold uppercase leading-tight tracking-normal" :class="hasSignal('would_use') ? 'text-white/90' : 'text-secondary/60'">
          {{ t('solutions.signals.would_use_button') }}
        </span>
      </button>
      <button
        type="button"
        :disabled="solutionsStore.loading.signal || solutionsStore.loading.retractSignal"
        class="flex flex-col items-center justify-center gap-1 rounded-xl border-2 px-2 py-3 text-center transition disabled:opacity-60"
        :class="hasSignal('used') ? 'border-secondary bg-secondary text-white shadow-sm' : 'border-[#E7E6F0] bg-[#F6F6FA] text-secondary hover:border-secondary/40'"
        @click="toggle('used')"
      >
        <span class="text-xl font-bold leading-none sm:text-2xl">{{ solution.signal_summary?.used ?? 0 }}</span>
        <span class="inline-flex items-center gap-1 text-[11px] font-semibold uppercase leading-tight tracking-normal" :class="hasSignal('used') ? 'text-white/90' : 'text-secondary/60'">
          {{ t('solutions.signals.used_button') }}
        </span>
      </button>
      <button
        type="button"
        :disabled="solutionsStore.loading.signal || solutionsStore.loading.retractSignal"
        class="flex flex-col items-center justify-center gap-1 rounded-xl border-2 px-2 py-3 text-center transition disabled:opacity-60"
        :class="hasSignal('would_pay') ? 'border-secondary bg-secondary text-white shadow-sm' : 'border-[#E7E6F0] bg-[#F6F6FA] text-secondary hover:border-secondary/40'"
        @click="toggle('would_pay')"
      >
        <span class="text-xl font-bold leading-none sm:text-2xl">{{ solution.signal_summary?.would_pay ?? 0 }}</span>
        <span class="inline-flex items-center gap-1 text-[11px] font-semibold uppercase leading-tight tracking-normal" :class="hasSignal('would_pay') ? 'text-white/90' : 'text-secondary/60'">
          {{ t('solutions.signals.would_pay_button') }}
        </span>
      </button>
    </div>

    <form v-if="hasSignal('would_pay')" class="mt-3 flex flex-col gap-2.5 rounded-xl bg-[#F6F6FA] p-3.5 sm:flex-row sm:items-end" @submit.prevent="submitPrice">
      <label class="flex-1 text-xs font-semibold text-secondary/70" for="expected-price">
        {{ t('solutions.signals.price_label') }}
        <input
          id="expected-price"
          v-model="priceInput"
          type="number"
          min="1"
          :placeholder="t('solutions.signals.price_placeholder')"
          class="mt-1 w-full rounded-lg border border-[#D8D7E4] bg-white px-3 py-2 text-sm font-medium text-secondary focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/30"
        />
      </label>
      <button
        type="submit"
        :disabled="solutionsStore.loading.updateSignal || !priceInput"
        class="shrink-0 rounded-lg bg-secondary px-5 py-2 text-sm font-semibold text-white transition hover:bg-secondary/90 disabled:opacity-60"
      >
        {{ t('solutions.signals.price_submit') }}
      </button>
    </form>

    <p v-if="authRequired" class="mt-2 text-sm text-red-600" role="alert">
      {{ t('solutions.signals.login_required') }}
      <NuxtLink :to="$localePath(loginLink)" class="underline">{{ t('auth.login_link') }}</NuxtLink>
    </p>
    <p v-else-if="solutionsStore.errors.signal.signal_type" class="mt-2 text-sm text-red-600" role="alert">
      {{ solutionsStore.errors.signal.signal_type[0] }}
    </p>
    <p v-if="solutionsStore.errors.updateSignal.expected_price" class="mt-2 text-sm text-red-600" role="alert">
      {{ solutionsStore.errors.updateSignal.expected_price[0] }}
    </p>
  </section>
</template>
