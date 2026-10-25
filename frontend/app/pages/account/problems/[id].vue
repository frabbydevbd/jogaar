<script setup>
import EvidenceList from '~/modules/problems/components/EvidenceList.vue'
import BackLink from '~/components/ui/BackLink.vue'

// See middleware/auth.js — plugins/auth.js already resolved the current
// user before this page rendered.
definePageMeta({ middleware: ['auth'] })

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const localePath = useLocalePath()
const problemsStore = useProblemsStore()
const commonStore = useCommonStore()

const loading = ref(true)
const loadError = ref('')

const form = reactive({ title: '', description: '', category_id: '' })
const evidenceType = ref('experience')
const evidenceDescription = ref('')
const evidenceUrl = ref('')
const evidenceFile = ref(null)
const evidenceFileInput = ref(null)
const evidenceTypes = ['experience', 'screenshot', 'document', 'link', 'survey']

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
  if (result.success) router.push(localePath('/account/problems'))
}

function onEvidenceFileChange(event) {
  evidenceFile.value = event.target.files?.[0] || null
}

async function addEvidence() {
  const data = { type: evidenceType.value, description: evidenceDescription.value || null }
  if (evidenceType.value === 'link') data.url = evidenceUrl.value
  if (evidenceFile.value) data.file = evidenceFile.value

  const result = await problemsStore.addEvidence(route.params.id, data)

  if (result.success) {
    evidenceDescription.value = ''
    evidenceUrl.value = ''
    evidenceFile.value = null
    if (evidenceFileInput.value) evidenceFileInput.value.value = ''
  }
}
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
   <div class="mx-auto max-w-2xl">
    <BackLink :to="$localePath('/account/problems')">{{ t('problems.back_to_my_problems') }}</BackLink>

    <p v-if="loading" class="text-sm text-[#6B697A]">…</p>
    <p v-else-if="loadError" class="text-red-600" role="alert">{{ loadError }}</p>

    <div v-else-if="problemsStore.myCurrent" v-reveal-stagger class="flex flex-col gap-6">
      <div class="rounded-2xl border border-[#E7E6F0] bg-white p-6">
        <div class="flex items-start justify-between gap-4">
          <h1 class="text-[22px] font-bold text-secondary">{{ problemsStore.myCurrent.title || t('problems.untitled') }}</h1>
          <span class="inline-flex shrink-0 rounded-lg bg-secondary/8 px-2.5 py-1 text-[11px] font-bold tracking-wide text-secondary uppercase">{{ t(`problems.statuses.${problemsStore.myCurrent.status}`) }}</span>
        </div>

        <p v-if="problemsStore.myCurrent.status === 'draft'" class="mt-3 text-sm text-[#6B697A]">{{ t('problems.draft_legacy_note') }}</p>

        <p v-if="problemsStore.myCurrent.rejection_reason" class="mt-3 text-sm text-red-600">
          {{ t('problems.rejection_reason_label') }}: {{ problemsStore.myCurrent.rejection_reason }}
        </p>

        <div class="mt-4 rounded-xl bg-[#F6F6FA] p-4 text-sm">
          <p class="font-semibold text-secondary">{{ t('problems.raw_submission_label') }}</p>
          <p class="mt-1 whitespace-pre-line text-[#6B697A]">{{ problemsStore.myCurrent.raw_submission }}</p>
        </div>

        <ul v-if="problemsStore.myCurrent.suggested_category || problemsStore.myCurrent.suggested_location" class="mt-3 flex flex-col gap-1 text-sm text-[#6B697A]">
          <li v-if="problemsStore.myCurrent.suggested_category">{{ t('problems.category_label') }} — {{ t('problems.suggested_pending', { name: problemsStore.myCurrent.suggested_category }) }}</li>
          <li v-if="problemsStore.myCurrent.suggested_location">{{ t('problems.location_label') }} — {{ t('problems.suggested_pending', { name: problemsStore.myCurrent.suggested_location }) }}</li>
        </ul>

        <form v-if="isEditable" class="mt-5 flex flex-col gap-3 border-t border-[#EFEEF5] pt-5" @submit.prevent="save">
          <label class="flex flex-col gap-1 text-sm font-semibold text-secondary" for="edit-title">
            {{ t('problems.title_label') }}
            <input id="edit-title" v-model="form.title" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
          </label>
          <p v-if="problemsStore.errors.save.title" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.save.title[0] }}</p>

          <label class="flex flex-col gap-1 text-sm font-semibold text-secondary" for="edit-description">
            {{ t('problems.description_label') }}
            <textarea id="edit-description" v-model="form.description" rows="4" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
          </label>

          <label class="flex flex-col gap-1 text-sm font-semibold text-secondary" for="edit-category">
            {{ t('problems.category_label') }}
            <select id="edit-category" v-model="form.category_id" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary">
              <option value="">{{ t('problems.category_none') }}</option>
              <option v-for="category in commonStore.categories" :key="category.id" :value="category.id">{{ $ln(category) }}</option>
            </select>
          </label>

          <div class="mt-1 flex flex-wrap gap-2">
            <button
              type="submit"
              :disabled="problemsStore.loading.save"
              class="rounded-md bg-secondary px-4 py-1.5 text-sm font-medium text-white hover:bg-secondary/90 disabled:opacity-60"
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
      </div>

      <div class="rounded-2xl border border-[#E7E6F0] bg-white p-6">
        <h2 class="mb-3 font-bold text-secondary">{{ t('problems.evidence_label') }}</h2>
        <EvidenceList :evidence="problemsStore.myCurrent.evidence" />

        <form class="mt-5 flex max-w-sm flex-col gap-2 border-t border-[#EFEEF5] pt-5" @submit.prevent="addEvidence">
          <label class="flex flex-col gap-1 text-sm font-semibold text-secondary" for="evidence-type">
            {{ t('problems.evidence_type_label') }}
            <select
              id="evidence-type"
              v-model="evidenceType"
              class="font-normal border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
            >
              <option v-for="type in evidenceTypes" :key="type" :value="type">{{ t(`problems.evidence_types.${type}`) }}</option>
            </select>
          </label>
          <p v-if="problemsStore.errors.evidence.type" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.evidence.type[0] }}</p>

          <textarea
            v-model="evidenceDescription"
            rows="2"
            :placeholder="t('problems.evidence_placeholder')"
            class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
          />

          <label v-if="evidenceType === 'link'" class="flex flex-col gap-1 text-sm font-semibold text-secondary" for="evidence-url">
            {{ t('problems.evidence_url_label') }}
            <input
              id="evidence-url"
              v-model="evidenceUrl"
              type="url"
              :placeholder="t('problems.evidence_url_placeholder')"
              class="font-normal border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
            />
          </label>
          <p v-if="problemsStore.errors.evidence.url" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.evidence.url[0] }}</p>

          <label class="flex flex-col gap-1 text-sm font-semibold text-secondary" for="evidence-file">
            {{ t('problems.evidence_file_label') }}
            <input
              id="evidence-file"
              ref="evidenceFileInput"
              type="file"
              accept="image/*"
              class="font-normal text-sm"
              @change="onEvidenceFileChange"
            />
          </label>
          <p v-if="problemsStore.errors.evidence.file" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.evidence.file[0] }}</p>

          <button
            type="submit"
            :disabled="problemsStore.loading.evidence"
            class="self-start rounded-md bg-gray-900 px-4 py-1.5 text-sm text-white hover:bg-gray-800 disabled:opacity-60"
          >
            {{ t('problems.evidence_add_button') }}
          </button>
        </form>
      </div>
    </div>
   </div>
  </div>
</template>
