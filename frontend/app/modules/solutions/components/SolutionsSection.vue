<script setup>
import SolutionCard from '~/modules/solutions/components/SolutionCard.vue'
import Modal from '~/components/ui/Modal.vue'

/**
 * The Problem detail page's "Solutions" section — the published Solutions
 * already attached to the Problem resource (problem.solutions/
 * solution_count, see ProblemController::show()) plus the "I have a
 * solution" creation entry point. No separate API call for the list — see
 * docs/SOLUTION_DOMAIN_DESIGN.md §15/§33 (avoid an unnecessary request when
 * the Problem detail response already supplies it).
 */
const { t } = useI18n()
const route = useRoute()
const authStore = useAuthStore()
const solutionsStore = useSolutionsStore()
const router = useRouter()
const localePath = useLocalePath()

const props = defineProps({
  problem: { type: Object, required: true },
})

const showForm = ref(false)
const form = reactive({ title: '', title_bn: '', description: '', description_bn: '', website_url: '', demo_url: '' })
const authRequired = ref(false)
const loginLink = computed(() => `/login?redirect=${encodeURIComponent(route.fullPath)}`)

const hasMore = computed(() => (props.problem.solution_count ?? 0) > (props.problem.solutions?.length ?? 0))

function openForm() {
  if (!authStore.isAuthenticated) {
    // Same inline login-required pattern as BuilderCommitment.vue/
    // ValidationButtons.vue, now linking to /login (middleware/auth.js).
    authRequired.value = true
    return
  }

  authRequired.value = false
  showForm.value = true
}

function closeForm() {
  showForm.value = false
}

async function submit() {
  const result = await solutionsStore.createSolution(props.problem.id, { ...form })
  if (result.success) router.push(localePath(`/account/solutions/${result.data.id}`))
}
</script>

<template>
  <section class="rounded-2xl border border-[#E7E6F0] bg-white p-5">
    <h2 class="font-semibold mb-3">{{ t('solutions.section_title') }}</h2>

    <p v-if="!problem.solutions?.length" class="text-sm text-gray-600">{{ t('solutions.none_yet') }}</p>

    <div v-else class="flex flex-col gap-3">
      <SolutionCard v-for="solution in problem.solutions" :key="solution.id" :solution="solution" />
      <p v-if="hasMore" class="text-xs text-gray-500">{{ t('solutions.showing_latest', { count: problem.solutions.length, total: problem.solution_count }) }}</p>
    </div>

    <div class="mt-4">
      <button
        type="button"
        class="rounded-md border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:border-secondary"
        @click="openForm"
      >
        {{ t('solutions.have_a_solution') }}
      </button>

      <p v-if="authRequired" class="mt-2 text-sm text-red-600" role="alert">
        {{ t('solutions.login_required') }}
        <NuxtLink :to="$localePath(loginLink)" class="underline">{{ t('auth.login_link') }}</NuxtLink>
      </p>
    </div>

    <Modal :open="showForm" :title="t('solutions.have_a_solution')" @close="closeForm">
      <form class="flex max-h-[70vh] flex-col gap-3 overflow-y-auto pr-1" @submit.prevent="submit">
        <label class="flex flex-col gap-1 text-sm font-semibold" for="solution-title">
          {{ t('solutions.form.title_label') }}
          <input id="solution-title" v-model="form.title" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
        </label>
        <p v-if="solutionsStore.errors.create.title" class="text-red-600 text-sm" role="alert">{{ solutionsStore.errors.create.title[0] }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="solution-title-bn">
          {{ t('solutions.form.title_bn_label') }}
          <input id="solution-title-bn" v-model="form.title_bn" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
        </label>
        <p v-if="solutionsStore.errors.create.title_bn" class="text-red-600 text-sm" role="alert">{{ solutionsStore.errors.create.title_bn[0] }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="solution-description">
          {{ t('solutions.form.description_label') }}
          <textarea id="solution-description" v-model="form.description" rows="4" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
        </label>
        <p v-if="solutionsStore.errors.create.description" class="text-red-600 text-sm" role="alert">{{ solutionsStore.errors.create.description[0] }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="solution-description-bn">
          {{ t('solutions.form.description_bn_label') }}
          <textarea id="solution-description-bn" v-model="form.description_bn" rows="4" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
        </label>
        <p v-if="solutionsStore.errors.create.description_bn" class="text-red-600 text-sm" role="alert">{{ solutionsStore.errors.create.description_bn[0] }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="solution-website">
          {{ t('solutions.form.website_url_label') }}
          <input id="solution-website" v-model="form.website_url" type="url" :placeholder="t('solutions.form.url_placeholder')" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
        </label>
        <p v-if="solutionsStore.errors.create.website_url" class="text-red-600 text-sm" role="alert">{{ solutionsStore.errors.create.website_url[0] }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="solution-demo">
          {{ t('solutions.form.demo_url_label') }}
          <input id="solution-demo" v-model="form.demo_url" type="url" :placeholder="t('solutions.form.url_placeholder')" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
        </label>
        <p v-if="solutionsStore.errors.create.demo_url" class="text-red-600 text-sm" role="alert">{{ solutionsStore.errors.create.demo_url[0] }}</p>

        <button
          type="submit"
          :disabled="solutionsStore.loading.create"
          class="self-start rounded-md bg-secondary px-5 py-2 font-semibold text-white hover:bg-secondary/90 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
        >
          {{ solutionsStore.loading.create ? t('solutions.form.submitting') : t('solutions.form.submit_button') }}
        </button>
      </form>
    </Modal>
  </section>
</template>
