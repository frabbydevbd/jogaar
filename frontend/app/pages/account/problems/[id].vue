<script setup>
import EvidenceList from '~/modules/problems/components/EvidenceList.vue'

// See middleware/auth.js — plugins/auth.js already resolved the current
// user before this page rendered.
definePageMeta({ middleware: ['auth'] })

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const problemsStore = useProblemsStore()
const commonStore = useCommonStore()

const loading = ref(true)
const loadError = ref('')

const form = reactive({ title: '', description: '', category_id: '' })
const evidenceDescription = ref('')

const isEditable = computed(() => ['draft', 'pending_review'].includes(problemsStore.myCurrent?.status))

async function load() {
  await Promise.all([problemsStore.fetchMyProblem(route.params.id), commonStore.fetchCategories()])

  if (problemsStore.myCurrent) {
    form.title = problemsStore.myCurrent.title || ''
    form.description = problemsStore.myCurrent.description || ''
    form.category_id = problemsStore.myCurrent.category?.id || ''
  } else {
    loadError.value = problemsStore.errors.myDetail
  }

  loading.value = false
}

onMounted(load)

async function save() {
  await problemsStore.updateMyProblem(route.params.id, {
    title: form.title,
    description: form.description,
    category_id: form.category_id || null,
  })
}

async function submitForReview() {
  await problemsStore.submitForReview(route.params.id)
}

async function remove() {
  const result = await problemsStore.deleteMyProblem(route.params.id, t('problems.confirm_delete'))
  if (result.success) router.push('/account/problems')
}

async function addEvidence() {
  const result = await problemsStore.addEvidence(route.params.id, {
    type: 'experience',
    description: evidenceDescription.value,
  })
  if (result.success) evidenceDescription.value = ''
}
</script>

<template>
  <div class="max-w-2xl mx-auto px-4 py-8">
    <p class="mb-4">
      <NuxtLink to="/account/problems" class="text-emerald-700 hover:underline">&larr; {{ t('problems.back_to_my_problems') }}</NuxtLink>
    </p>

    <p v-if="loading">…</p>
    <p v-else-if="loadError" class="text-red-600" role="alert">{{ loadError }}</p>

    <template v-else-if="problemsStore.myCurrent">
      <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-semibold">{{ problemsStore.myCurrent.title || t('problems.untitled') }}</h1>
        <span class="text-xs rounded-full bg-gray-100 px-2 py-0.5">{{ t(`problems.statuses.${problemsStore.myCurrent.status}`) }}</span>
      </div>

      <p v-if="problemsStore.myCurrent.rejection_reason" class="mb-4 text-red-600">
        {{ t('problems.rejection_reason_label') }}: {{ problemsStore.myCurrent.rejection_reason }}
      </p>

      <div class="mb-6 rounded-md bg-gray-50 p-3 text-sm text-gray-600">
        <p class="font-semibold text-gray-800">{{ t('problems.raw_submission_label') }}</p>
        <p class="whitespace-pre-line">{{ problemsStore.myCurrent.raw_submission }}</p>
      </div>

      <form v-if="isEditable" class="flex flex-col gap-3 mb-6" @submit.prevent="save">
        <label class="flex flex-col gap-1 text-sm font-semibold" for="edit-title">
          {{ t('problems.title_label') }}
          <input id="edit-title" v-model="form.title" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
        </label>
        <p v-if="problemsStore.errors.save.title" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.save.title[0] }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="edit-description">
          {{ t('problems.description_label') }}
          <textarea id="edit-description" v-model="form.description" rows="4" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
        </label>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="edit-category">
          {{ t('problems.category_label') }}
          <select id="edit-category" v-model="form.category_id" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="">{{ t('problems.all_categories') }}</option>
            <option v-for="category in commonStore.categories" :key="category.id" :value="category.id">{{ category.name }}</option>
          </select>
        </label>

        <div class="flex flex-wrap gap-2">
          <button
            type="submit"
            :disabled="problemsStore.loading.save"
            class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-60"
          >
            {{ problemsStore.loading.save ? t('problems.saving') : t('problems.save_button') }}
          </button>

          <button
            v-if="problemsStore.myCurrent.status === 'draft'"
            type="button"
            :disabled="problemsStore.loading.submitForReview"
            class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60"
            @click="submitForReview"
          >
            {{ t('problems.submit_for_review_button') }}
          </button>

          <button
            v-if="problemsStore.myCurrent.status === 'draft'"
            type="button"
            :disabled="problemsStore.loading.delete"
            class="rounded-md bg-red-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-60"
            @click="remove"
          >
            {{ t('problems.delete_button') }}
          </button>
        </div>
        <p v-if="problemsStore.errors.submitForReview" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.submitForReview }}</p>
      </form>

      <div class="mb-6">
        <h2 class="font-semibold mb-2">{{ t('problems.evidence_label') }}</h2>
        <EvidenceList :evidence="problemsStore.myCurrent.evidence" />

        <form class="mt-3 flex flex-col gap-2 max-w-sm" @submit.prevent="addEvidence">
          <textarea
            v-model="evidenceDescription"
            rows="2"
            :placeholder="t('problems.evidence_placeholder')"
            class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
          />
          <button
            type="submit"
            :disabled="problemsStore.loading.evidence"
            class="self-start rounded-md bg-gray-900 px-4 py-1.5 text-sm text-white hover:bg-gray-800 disabled:opacity-60"
          >
            {{ t('problems.evidence_add_button') }}
          </button>
        </form>
      </div>
    </template>
  </div>
</template>
