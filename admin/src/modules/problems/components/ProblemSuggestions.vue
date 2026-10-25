<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useCommonStore } from '../../../stores/common'
import { useProblemsStore } from '../stores/problems'

/**
 * The submitter picked "Others" for category and/or location and typed
 * their own. Admin can: edit the name and approve it (creates a real,
 * active Category/Location assigned to this problem — a normal option
 * everywhere from then on), map it to an existing option instead, or
 * dismiss it. See docs/PROBLEM_DOMAIN_DESIGN.md §7.
 */
const props = defineProps({
  problem: { type: Object, required: true },
})

const problemsStore = useProblemsStore()
const commonStore = useCommonStore()

const LOCATION_PARENT_TYPE = { division: null, district: 'division', upazila: 'district' }

const categoryForm = reactive({ name: '', name_bn: '', slug: '', parent_id: '' })
const locationForm = reactive({ name: '', name_bn: '', slug: '', type: 'district', parent_id: '' })
const existingCategoryId = ref('')
const existingLocationId = ref('')
const activeKind = ref(null)

watch(
  () => [props.problem.suggested_category, props.problem.suggested_location],
  ([category, location]) => {
    Object.assign(categoryForm, { name: category || '', name_bn: category || '', slug: '', parent_id: '' })
    Object.assign(locationForm, { name: location || '', name_bn: location || '', slug: '', type: 'district', parent_id: '' })
    existingCategoryId.value = ''
    existingLocationId.value = ''
  },
  { immediate: true },
)

onMounted(() => {
  commonStore.fetchCategories()
  commonStore.fetchLocations()
})

const rootCategories = computed(() => commonStore.categories.filter((c) => !c.parent_id))
const locationParentType = computed(() => LOCATION_PARENT_TYPE[locationForm.type])
const locationParents = computed(() => commonStore.locations.filter((l) => l.type === locationParentType.value))

watch(() => locationForm.type, () => {
  locationForm.parent_id = ''
})

const errorFor = (kind, field) => (activeKind.value === kind ? problemsStore.errors.suggestion?.[field]?.[0] : null)

function payload(form) {
  const data = { ...form, parent_id: form.parent_id || null }
  if (!data.slug) delete data.slug
  return data
}

function approve(kind) {
  activeKind.value = kind
  problemsStore.approveSuggestion(props.problem.id, kind, payload(kind === 'category' ? categoryForm : locationForm))
}

function dismiss(kind) {
  activeKind.value = kind
  problemsStore.dismissSuggestion(props.problem.id, kind)
}

function useExisting(kind) {
  activeKind.value = kind
  const field = kind === 'category' ? 'category_id' : 'location_id'
  const value = kind === 'category' ? existingCategoryId.value : existingLocationId.value
  if (value) problemsStore.updateProblem(props.problem.id, { [field]: value })
}

const inputClass = 'font-normal border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500'
</script>

<template>
  <section v-if="problem.suggested_category || problem.suggested_location" class="rounded-md border border-amber-300 bg-amber-50 p-3">
    <h2 class="font-semibold">Submitter suggestions</h2>
    <p class="mb-3 text-sm text-gray-600">
      The submitter couldn't find a matching option and typed their own. Edit and approve to add it as a real option, use an existing one, or dismiss.
    </p>

    <!-- Category -->
    <div v-if="problem.suggested_category" class="mb-4 rounded-md border border-amber-200 bg-white p-3">
      <p class="text-sm">Suggested category: <strong>“{{ problem.suggested_category }}”</strong></p>

      <form class="mt-3 grid grid-cols-2 gap-3" @submit.prevent="approve('category')">
        <label class="flex flex-col gap-1 text-sm font-semibold" for="sg-cat-name">
          Name
          <input id="sg-cat-name" v-model="categoryForm.name" type="text" required :class="inputClass" />
          <span v-if="errorFor('category', 'name')" class="font-normal text-red-600" role="alert">{{ errorFor('category', 'name') }}</span>
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold" for="sg-cat-name-bn">
          Name (bn)
          <input id="sg-cat-name-bn" v-model="categoryForm.name_bn" type="text" required :class="inputClass" />
          <span v-if="errorFor('category', 'name_bn')" class="font-normal text-red-600" role="alert">{{ errorFor('category', 'name_bn') }}</span>
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold" for="sg-cat-parent">
          Parent category (optional)
          <select id="sg-cat-parent" v-model="categoryForm.parent_id" :class="inputClass">
            <option value="">— none (top level) —</option>
            <option v-for="category in rootCategories" :key="category.id" :value="category.id">{{ category.name }}</option>
          </select>
          <span v-if="errorFor('category', 'parent_id')" class="font-normal text-red-600" role="alert">{{ errorFor('category', 'parent_id') }}</span>
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold" for="sg-cat-slug">
          Slug (optional — generated from name)
          <input id="sg-cat-slug" v-model="categoryForm.slug" type="text" :class="inputClass" />
          <span v-if="errorFor('category', 'slug')" class="font-normal text-red-600" role="alert">{{ errorFor('category', 'slug') }}</span>
        </label>

        <div class="col-span-2 flex flex-wrap items-center gap-2">
          <button type="submit" :disabled="problemsStore.loading.suggestion" class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60">
            Approve &amp; create category
          </button>
          <button type="button" :disabled="problemsStore.loading.suggestion" class="rounded-md border border-gray-300 px-4 py-1.5 text-sm hover:bg-gray-50 disabled:opacity-60" @click="dismiss('category')">
            Dismiss
          </button>
        </div>
      </form>

      <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3 text-sm">
        <label for="sg-cat-existing" class="font-semibold">Or use existing:</label>
        <select id="sg-cat-existing" v-model="existingCategoryId" :class="inputClass">
          <option value="">Choose…</option>
          <option v-for="category in commonStore.categories" :key="category.id" :value="category.id">{{ category.name }}</option>
        </select>
        <button type="button" :disabled="!existingCategoryId || problemsStore.loading.save" class="rounded-md border border-gray-300 px-3 py-1.5 hover:bg-gray-50 disabled:opacity-60" @click="useExisting('category')">
          Assign
        </button>
      </div>
      <p v-if="errorFor('category', 'suggestion')" class="mt-2 text-sm text-red-600" role="alert">{{ errorFor('category', 'suggestion') }}</p>
    </div>

    <!-- Location -->
    <div v-if="problem.suggested_location" class="rounded-md border border-amber-200 bg-white p-3">
      <p class="text-sm">Suggested location: <strong>“{{ problem.suggested_location }}”</strong></p>

      <form class="mt-3 grid grid-cols-2 gap-3" @submit.prevent="approve('location')">
        <label class="flex flex-col gap-1 text-sm font-semibold" for="sg-loc-name">
          Name
          <input id="sg-loc-name" v-model="locationForm.name" type="text" required :class="inputClass" />
          <span v-if="errorFor('location', 'name')" class="font-normal text-red-600" role="alert">{{ errorFor('location', 'name') }}</span>
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold" for="sg-loc-name-bn">
          Name (bn)
          <input id="sg-loc-name-bn" v-model="locationForm.name_bn" type="text" required :class="inputClass" />
          <span v-if="errorFor('location', 'name_bn')" class="font-normal text-red-600" role="alert">{{ errorFor('location', 'name_bn') }}</span>
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold" for="sg-loc-type">
          Type
          <select id="sg-loc-type" v-model="locationForm.type" :class="inputClass">
            <option value="division">division</option>
            <option value="district">district</option>
            <option value="upazila">upazila</option>
          </select>
          <span v-if="errorFor('location', 'type')" class="font-normal text-red-600" role="alert">{{ errorFor('location', 'type') }}</span>
        </label>
        <label v-if="locationParentType" class="flex flex-col gap-1 text-sm font-semibold" for="sg-loc-parent">
          Parent {{ locationParentType }}
          <select id="sg-loc-parent" v-model="locationForm.parent_id" required :class="inputClass">
            <option value="">Choose…</option>
            <option v-for="location in locationParents" :key="location.id" :value="location.id">{{ location.name }}</option>
          </select>
          <span v-if="errorFor('location', 'parent_id')" class="font-normal text-red-600" role="alert">{{ errorFor('location', 'parent_id') }}</span>
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold" for="sg-loc-slug">
          Slug (optional — generated from name)
          <input id="sg-loc-slug" v-model="locationForm.slug" type="text" :class="inputClass" />
          <span v-if="errorFor('location', 'slug')" class="font-normal text-red-600" role="alert">{{ errorFor('location', 'slug') }}</span>
        </label>

        <div class="col-span-2 flex flex-wrap items-center gap-2">
          <button type="submit" :disabled="problemsStore.loading.suggestion" class="rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60">
            Approve &amp; create location
          </button>
          <button type="button" :disabled="problemsStore.loading.suggestion" class="rounded-md border border-gray-300 px-4 py-1.5 text-sm hover:bg-gray-50 disabled:opacity-60" @click="dismiss('location')">
            Dismiss
          </button>
        </div>
      </form>

      <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3 text-sm">
        <label for="sg-loc-existing" class="font-semibold">Or use existing:</label>
        <select id="sg-loc-existing" v-model="existingLocationId" :class="inputClass">
          <option value="">Choose…</option>
          <option v-for="location in commonStore.locations" :key="location.id" :value="location.id">{{ location.name }} ({{ location.type }})</option>
        </select>
        <button type="button" :disabled="!existingLocationId || problemsStore.loading.save" class="rounded-md border border-gray-300 px-3 py-1.5 hover:bg-gray-50 disabled:opacity-60" @click="useExisting('location')">
          Assign
        </button>
      </div>
      <p v-if="errorFor('location', 'suggestion')" class="mt-2 text-sm text-red-600" role="alert">{{ errorFor('location', 'suggestion') }}</p>
    </div>
  </section>
</template>
