<script setup>
/**
 * Submit/edit/delete the current viewer's own feedback. Hidden for guests
 * (inline login-required link, same convention as SolutionSignalButtons.vue)
 * and for the solution's own owner (see the is_own_solution note there —
 * same client-side comparison, same non-security-sensitive reasoning).
 * See docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §6/§8/§18.
 */
const { t } = useI18n()
const route = useRoute()
const authStore = useAuthStore()
const solutionsStore = useSolutionsStore()

const props = defineProps({
  solution: { type: Object, required: true },
})

const MAX_LENGTH = 2000

const isOwner = computed(() => !!authStore.user && !!props.solution.user && authStore.user.id === props.solution.user.id)
const hasOwnFeedback = computed(() => !!props.solution.my_feedback)
const loginLink = computed(() => `/login?redirect=${encodeURIComponent(route.fullPath)}`)

const text = ref('')
const authRequired = ref(false)

watch(
  () => props.solution.my_feedback,
  (feedback) => {
    text.value = feedback?.feedback_text || ''
  },
  { immediate: true },
)

function openForm() {
  if (!authStore.isAuthenticated) {
    authRequired.value = true
    return
  }
  authRequired.value = false
}

async function submit() {
  const result = hasOwnFeedback.value
    ? await solutionsStore.updateFeedback(props.solution.id, text.value)
    : await solutionsStore.submitFeedback(props.solution.id, text.value)

  if (result.success) text.value = result.data.feedback_text
}

async function remove() {
  const result = await solutionsStore.deleteFeedback(props.solution.id, t('solutions.feedback.confirm_delete'))
  if (result.success) text.value = ''
}
</script>

<template>
  <section v-if="!isOwner">
    <template v-if="hasOwnFeedback">
      <h2 class="font-semibold mb-2">{{ t('solutions.feedback.your_feedback_title') }}</h2>

      <p v-if="solution.my_feedback.status === 'hidden'" class="mb-2 text-sm text-amber-700" role="status">
        {{ t('solutions.feedback.hidden_notice') }}
      </p>

      <form class="flex flex-col gap-2 max-w-sm" @submit.prevent="submit">
        <textarea
          v-model="text"
          rows="3"
          :maxlength="MAX_LENGTH"
          class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
        />
        <p class="text-xs text-gray-500">{{ t('solutions.feedback.char_count', { count: text.length, max: MAX_LENGTH }) }}</p>
        <p v-if="solutionsStore.errors.updateFeedback.feedback_text" class="text-red-600 text-sm" role="alert">
          {{ solutionsStore.errors.updateFeedback.feedback_text[0] }}
        </p>
        <div class="flex gap-2">
          <button
            type="submit"
            :disabled="solutionsStore.loading.updateFeedback || !text"
            class="self-start rounded-md bg-gray-900 px-4 py-1.5 text-sm text-white hover:bg-gray-800 disabled:opacity-60"
          >
            {{ solutionsStore.loading.updateFeedback ? t('solutions.feedback.saving') : t('solutions.feedback.save_button') }}
          </button>
          <button
            type="button"
            :disabled="solutionsStore.loading.deleteFeedback"
            class="self-start rounded-md border border-red-300 px-4 py-1.5 text-sm text-red-700 hover:border-red-500 disabled:opacity-60"
            @click="remove"
          >
            {{ t('solutions.feedback.delete_button') }}
          </button>
        </div>
      </form>
    </template>

    <details v-else class="text-sm" @toggle="openForm">
      <summary class="cursor-pointer text-gray-600">{{ t('solutions.feedback.leave_feedback_toggle') }}</summary>

      <form v-if="authStore.isAuthenticated" class="mt-2 flex flex-col gap-2 max-w-sm" @submit.prevent="submit">
        <textarea
          v-model="text"
          rows="3"
          :maxlength="MAX_LENGTH"
          :placeholder="t('solutions.feedback.placeholder')"
          class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
        />
        <p class="text-xs text-gray-500">{{ t('solutions.feedback.char_count', { count: text.length, max: MAX_LENGTH }) }}</p>
        <p v-if="solutionsStore.errors.feedback.feedback_text" class="text-red-600 text-sm" role="alert">
          {{ solutionsStore.errors.feedback.feedback_text[0] }}
        </p>
        <button
          type="submit"
          :disabled="solutionsStore.loading.feedback || !text"
          class="self-start rounded-md bg-gray-900 px-4 py-1.5 text-sm text-white hover:bg-gray-800 disabled:opacity-60"
        >
          {{ solutionsStore.loading.feedback ? t('solutions.feedback.submitting') : t('solutions.feedback.submit_button') }}
        </button>
      </form>

      <p v-else-if="authRequired" class="mt-2 text-sm text-red-600" role="alert">
        {{ t('solutions.feedback.login_required') }}
        <NuxtLink :to="$localePath(loginLink)" class="underline">{{ t('auth.login_link') }}</NuxtLink>
      </p>
    </details>
  </section>
</template>
