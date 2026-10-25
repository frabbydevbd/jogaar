<script setup>
/**
 * One-step problem submission — title + description (+ optional category/
 * location) goes straight to review; there is no draft-then-submit step.
 * See docs/PROBLEM_DOMAIN_DESIGN.md §7.
 *
 * Guests can fill the form too: on submit they're sent to /login (which
 * comes back here via ?redirect=), and what they typed is restored from a
 * per-device autosave. The autosave is a convenience only — every access
 * is try/catch'd and the form works the same without it.
 *
 * Category/location each end with an "Others" option: picking it reveals a
 * text box, sent as suggested_category/suggested_location instead of an id.
 * An admin approves it into a real option (or dismisses it) during review.
 */
const emit = defineEmits(['submitted'])

const { t, locale } = useI18n()
const route = useRoute()
const router = useRouter()
const localePath = useLocalePath()
const authStore = useAuthStore()
const problemsStore = useProblemsStore()
const commonStore = useCommonStore()

const DRAFT_KEY = 'jb.submit-problem-draft'
const TITLE_MAX = 255
const DESCRIPTION_MIN = 10
const OTHER = 'other'

const form = reactive({ title: '', raw_submission: '', category_id: '', location_id: '', suggested_category: '', suggested_location: '' })
const restored = ref(false)
const suggestedCategoryInput = ref(null)
const suggestedLocationInput = ref(null)

// Jump straight into the text box the moment "Others" is picked.
watch(() => form.category_id, (value) => value === OTHER && nextTick(() => suggestedCategoryInput.value?.focus()))
watch(() => form.location_id, (value) => value === OTHER && nextTick(() => suggestedLocationInput.value?.focus()))

const localizedName = (item) => (locale.value === 'bn' ? item.name_bn || item.name : item.name)

// Divisions + districts only — upazila is finer than a submitter needs to
// pick, and the admin can still narrow it during review.
const divisions = computed(() => commonStore.locations.filter((l) => l.type === 'division'))
const districts = computed(() => commonStore.locations.filter((l) => l.type === 'district'))

const descriptionLength = computed(() => form.raw_submission.trim().length)

function readDraft() {
  try {
    const saved = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null')
    return saved && typeof saved === 'object' ? saved : null
  } catch {
    return null
  }
}

function writeDraft() {
  try {
    if (form.title || form.raw_submission) localStorage.setItem(DRAFT_KEY, JSON.stringify(form))
    else localStorage.removeItem(DRAFT_KEY)
  } catch {
    // Storage blocked (private mode etc.) — autosave is optional.
  }
}

function clearDraft() {
  try {
    localStorage.removeItem(DRAFT_KEY)
  } catch {
    // ignore
  }
}

onMounted(() => {
  const saved = readDraft()
  if (saved) {
    for (const key of Object.keys(form)) {
      if (typeof saved[key] === 'string' || typeof saved[key] === 'number') form[key] = saved[key]
    }
    restored.value = !!(saved.title || saved.raw_submission)
  }

  watch(form, writeDraft, { deep: true })
})

function discardDraft() {
  form.title = ''
  form.raw_submission = ''
  form.category_id = ''
  form.location_id = ''
  form.suggested_category = ''
  form.suggested_location = ''
  restored.value = false
  clearDraft()
}

async function submit() {
  if (!authStore.isAuthenticated) {
    writeDraft()
    router.push(localePath({ path: '/login', query: { redirect: route.fullPath } }))
    return
  }

  const result = await problemsStore.submitProblem({
    title: form.title.trim(),
    raw_submission: form.raw_submission.trim(),
    category_id: form.category_id === OTHER ? null : form.category_id || null,
    location_id: form.location_id === OTHER ? null : form.location_id || null,
    suggested_category: form.category_id === OTHER ? form.suggested_category.trim() || null : null,
    suggested_location: form.location_id === OTHER ? form.suggested_location.trim() || null : null,
  })

  if (result.success) {
    discardDraft()
    emit('submitted', result.data)
  }
}

const fieldError = (field) => problemsStore.errors.submit?.[field]?.[0]
</script>

<template>
  <form class="flex flex-col gap-5" novalidate @submit.prevent="submit">
    <div v-if="restored" class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-primary/10 px-4 py-2.5 text-sm text-secondary" role="status">
      <span>{{ t('problems.submit_draft_restored') }}</span>
      <button type="button" class="font-semibold underline-offset-2 hover:underline" @click="discardDraft">
        {{ t('problems.submit_draft_discard') }}
      </button>
    </div>

    <div class="flex flex-col gap-1.5">
      <label class="text-sm font-semibold text-secondary" for="submit-title">
        {{ t('problems.submit_title_label') }}
      </label>
      <input
        id="submit-title"
        v-model="form.title"
        type="text"
        required
        minlength="5"
        :maxlength="TITLE_MAX"
        autocomplete="off"
        :placeholder="t('problems.submit_title_placeholder')"
        :aria-invalid="!!fieldError('title')"
        aria-describedby="submit-title-hint"
        class="rounded-lg border border-gray-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-secondary"
      />
      <p id="submit-title-hint" class="text-xs text-[#6B697A]">{{ t('problems.submit_title_hint') }}</p>
      <p v-if="fieldError('title')" class="text-sm text-red-600" role="alert">{{ fieldError('title') }}</p>
    </div>

    <div class="flex flex-col gap-1.5">
      <label class="text-sm font-semibold text-secondary" for="submit-description">
        {{ t('problems.submit_label') }}
      </label>
      <textarea
        id="submit-description"
        v-model="form.raw_submission"
        rows="7"
        required
        :minlength="DESCRIPTION_MIN"
        maxlength="10000"
        :placeholder="t('problems.submit_placeholder')"
        :aria-invalid="!!fieldError('raw_submission')"
        aria-describedby="submit-description-hint"
        class="rounded-lg border border-gray-300 px-3 py-2.5 leading-relaxed focus:outline-none focus:ring-2 focus:ring-secondary"
      />
      <div id="submit-description-hint" class="flex justify-between gap-3 text-xs text-[#6B697A]">
        <span>{{ t('problems.submit_description_hint') }}</span>
        <span v-if="descriptionLength < DESCRIPTION_MIN" class="shrink-0">{{ t('problems.submit_chars_needed', { count: DESCRIPTION_MIN - descriptionLength }) }}</span>
      </div>
      <p v-if="fieldError('raw_submission')" class="text-sm text-red-600" role="alert">{{ fieldError('raw_submission') }}</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div class="flex flex-col gap-1.5">
        <label class="text-sm font-semibold text-secondary" for="submit-category">
          {{ t('problems.category_label') }} <span class="font-normal text-[#6B697A]">({{ t('problems.optional') }})</span>
        </label>
        <select
          id="submit-category"
          v-model="form.category_id"
          class="rounded-lg border border-gray-300 bg-white px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-secondary"
        >
          <option value="">{{ t('problems.not_sure') }}</option>
          <option v-for="category in commonStore.categories" :key="category.id" :value="category.id">{{ localizedName(category) }}</option>
          <option :value="OTHER">{{ t('problems.other_option') }}</option>
        </select>
        <input
          v-if="form.category_id === OTHER"
          id="submit-suggested-category"
          ref="suggestedCategoryInput"
          v-model="form.suggested_category"
          type="text"
          maxlength="100"
          autocomplete="off"
          :aria-label="t('problems.other_category_label')"
          :placeholder="t('problems.other_category_placeholder')"
          class="rounded-lg border border-gray-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-secondary"
        />
        <p v-if="fieldError('category_id')" class="text-sm text-red-600" role="alert">{{ fieldError('category_id') }}</p>
        <p v-if="fieldError('suggested_category')" class="text-sm text-red-600" role="alert">{{ fieldError('suggested_category') }}</p>
      </div>

      <div class="flex flex-col gap-1.5">
        <label class="text-sm font-semibold text-secondary" for="submit-location">
          {{ t('problems.location_label') }} <span class="font-normal text-[#6B697A]">({{ t('problems.optional') }})</span>
        </label>
        <select
          id="submit-location"
          v-model="form.location_id"
          class="rounded-lg border border-gray-300 bg-white px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-secondary"
        >
          <option value="">{{ t('problems.anywhere_in_bd') }}</option>
          <optgroup v-if="divisions.length" :label="t('problems.location_divisions')">
            <option v-for="location in divisions" :key="location.id" :value="location.id">{{ localizedName(location) }}</option>
          </optgroup>
          <optgroup v-if="districts.length" :label="t('problems.location_districts')">
            <option v-for="location in districts" :key="location.id" :value="location.id">{{ localizedName(location) }}</option>
          </optgroup>
          <option :value="OTHER">{{ t('problems.other_option') }}</option>
        </select>
        <input
          v-if="form.location_id === OTHER"
          id="submit-suggested-location"
          ref="suggestedLocationInput"
          v-model="form.suggested_location"
          type="text"
          maxlength="100"
          autocomplete="off"
          :aria-label="t('problems.other_location_label')"
          :placeholder="t('problems.other_location_placeholder')"
          class="rounded-lg border border-gray-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-secondary"
        />
        <p v-if="fieldError('location_id')" class="text-sm text-red-600" role="alert">{{ fieldError('location_id') }}</p>
        <p v-if="fieldError('suggested_location')" class="text-sm text-red-600" role="alert">{{ fieldError('suggested_location') }}</p>
      </div>
    </div>

    <p v-if="!authStore.isAuthenticated" class="rounded-xl bg-[#F6F6FA] px-4 py-3 text-sm text-[#6B697A]">
      {{ t('problems.submit_guest_note') }}
    </p>

    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
      <button
        type="submit"
        :disabled="problemsStore.loading.submit || !form.title.trim() || descriptionLength < DESCRIPTION_MIN"
        class="rounded-full bg-secondary px-6 py-3 font-semibold text-white hover:bg-secondary/90 disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-1"
      >
        <template v-if="problemsStore.loading.submit">{{ t('problems.submitting') }}</template>
        <template v-else-if="authStore.isAuthenticated">{{ t('problems.submit_button') }}</template>
        <template v-else>{{ t('problems.submit_login_button') }}</template>
      </button>
      <p class="text-xs text-[#6B697A]">{{ t('problems.submit_review_note') }}</p>
    </div>
  </form>
</template>
