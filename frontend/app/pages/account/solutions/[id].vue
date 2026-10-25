<script setup>
import BackLink from '~/components/ui/BackLink.vue'

// See middleware/auth.js — plugins/auth.js already resolved the current
// user before this page rendered.
definePageMeta({ middleware: ['auth'] })

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const localePath = useLocalePath()
const solutionsStore = useSolutionsStore()

const loading = ref(true)
const loadError = ref('')

const form = reactive({ title: '', title_bn: '', description: '', description_bn: '', website_url: '', demo_url: '' })

// draft: can edit; rejected: can edit and resubmit; pending_review/
// published/archived: not owner-editable — see docs/SOLUTION_DOMAIN_DESIGN.md
// §17 and SolutionService::updateOwn().
const isEditable = computed(() => ['draft', 'rejected'].includes(solutionsStore.myCurrent?.status))
const canSubmit = computed(() => ['draft', 'rejected'].includes(solutionsStore.myCurrent?.status))
const canDelete = computed(() => solutionsStore.myCurrent?.status === 'draft')

async function load() {
  await solutionsStore.fetchMySolution(route.params.id)

  if (solutionsStore.myCurrent) {
    form.title = solutionsStore.myCurrent.title || ''
    form.title_bn = solutionsStore.myCurrent.title_bn || ''
    form.description = solutionsStore.myCurrent.description || ''
    form.description_bn = solutionsStore.myCurrent.description_bn || ''
    form.website_url = solutionsStore.myCurrent.website_url || ''
    form.demo_url = solutionsStore.myCurrent.demo_url || ''
  } else {
    loadError.value = solutionsStore.errors.myDetail
  }

  loading.value = false
}

onMounted(load)

async function save() {
  await solutionsStore.updateMySolution(route.params.id, { ...form })
}

async function submitForReview() {
  await solutionsStore.submitForReview(route.params.id)
}

async function remove() {
  const result = await solutionsStore.deleteMySolution(route.params.id, t('solutions.confirm_delete'))
  if (result.success) router.push(localePath('/account/solutions'))
}
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
   <div class="max-w-2xl mx-auto">
    <BackLink :to="$localePath('/account/solutions')">{{ t('solutions.back_to_my_solutions') }}</BackLink>

    <p v-if="loading">…</p>
    <p v-else-if="loadError" class="text-red-600" role="alert">{{ loadError }}</p>

    <template v-else-if="solutionsStore.myCurrent">
      <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-semibold">{{ solutionsStore.myCurrent.title }}</h1>
        <span class="text-xs rounded-full bg-gray-100 px-2 py-0.5">{{ t(`solutions.statuses.${solutionsStore.myCurrent.status}`) }}</span>
      </div>

      <p class="mb-4 text-sm text-gray-600">
        {{ t('solutions.for_problem', { title: solutionsStore.myCurrent.problem?.title }) }}
      </p>

      <p v-if="solutionsStore.myCurrent.status === 'rejected'" class="mb-4 text-red-600">
        {{ t('solutions.rejected_notice') }}
      </p>

      <form v-if="isEditable" class="flex flex-col gap-3 mb-6" @submit.prevent="save">
        <label class="flex flex-col gap-1 text-sm font-semibold" for="edit-title">
          {{ t('solutions.form.title_label') }}
          <input id="edit-title" v-model="form.title" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
        </label>
        <p v-if="solutionsStore.errors.save.title" class="text-red-600 text-sm" role="alert">{{ solutionsStore.errors.save.title[0] }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="edit-title-bn">
          {{ t('solutions.form.title_bn_label') }}
          <input id="edit-title-bn" v-model="form.title_bn" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
        </label>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="edit-description">
          {{ t('solutions.form.description_label') }}
          <textarea id="edit-description" v-model="form.description" rows="4" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
        </label>
        <p v-if="solutionsStore.errors.save.description" class="text-red-600 text-sm" role="alert">{{ solutionsStore.errors.save.description[0] }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="edit-description-bn">
          {{ t('solutions.form.description_bn_label') }}
          <textarea id="edit-description-bn" v-model="form.description_bn" rows="4" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
        </label>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="edit-website">
          {{ t('solutions.form.website_url_label') }}
          <input id="edit-website" v-model="form.website_url" type="url" :placeholder="t('solutions.form.url_placeholder')" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
        </label>
        <p v-if="solutionsStore.errors.save.website_url" class="text-red-600 text-sm" role="alert">{{ solutionsStore.errors.save.website_url[0] }}</p>

        <label class="flex flex-col gap-1 text-sm font-semibold" for="edit-demo">
          {{ t('solutions.form.demo_url_label') }}
          <input id="edit-demo" v-model="form.demo_url" type="url" :placeholder="t('solutions.form.url_placeholder')" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-secondary" />
        </label>
        <p v-if="solutionsStore.errors.save.demo_url" class="text-red-600 text-sm" role="alert">{{ solutionsStore.errors.save.demo_url[0] }}</p>

        <div class="flex flex-wrap gap-2">
          <button
            type="submit"
            :disabled="solutionsStore.loading.save"
            class="rounded-md bg-secondary px-4 py-1.5 text-sm font-medium text-white hover:bg-secondary/90 disabled:opacity-60"
          >
            {{ solutionsStore.loading.save ? t('solutions.form.saving') : t('solutions.form.save_button') }}
          </button>

          <button
            v-if="canSubmit"
            type="button"
            :disabled="solutionsStore.loading.submitForReview"
            class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60"
            @click="submitForReview"
          >
            {{ t('solutions.form.submit_for_review_button') }}
          </button>

          <button
            v-if="canDelete"
            type="button"
            :disabled="solutionsStore.loading.delete"
            class="rounded-md bg-red-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-60"
            @click="remove"
          >
            {{ t('solutions.form.delete_button') }}
          </button>
        </div>
        <p v-if="solutionsStore.errors.submitForReview" class="text-red-600 text-sm" role="alert">{{ solutionsStore.errors.submitForReview }}</p>
      </form>

      <template v-else>
        <p class="whitespace-pre-line">{{ solutionsStore.myCurrent.description }}</p>
      </template>
    </template>
   </div>
  </div>
</template>
