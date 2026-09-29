<script setup>
import { onMounted, reactive, watch } from 'vue'
import { useCommonStore } from '../../../stores/common'
import { useProblemsStore } from '../stores/problems'

const props = defineProps({
  problem: { type: Object, required: true },
})

const problemsStore = useProblemsStore()
const commonStore = useCommonStore()

const form = reactive({
  title: '',
  title_bn: '',
  description: '',
  description_bn: '',
  category_id: '',
  industry_id: '',
  location_id: '',
  frequency: '',
  severity: '',
  current_workaround: '',
  current_workaround_bn: '',
})

function syncFromProblem(problem) {
  form.title = problem.title || ''
  form.title_bn = problem.title_bn || ''
  form.description = problem.description || ''
  form.description_bn = problem.description_bn || ''
  form.category_id = problem.category?.id || ''
  form.industry_id = problem.industry?.id || ''
  form.location_id = problem.location?.id || ''
  form.frequency = problem.frequency || ''
  form.severity = problem.severity || ''
  form.current_workaround = problem.current_workaround || ''
  form.current_workaround_bn = problem.current_workaround_bn || ''
}

watch(() => props.problem, syncFromProblem, { immediate: true })

onMounted(() => {
  commonStore.fetchCategories()
  commonStore.fetchIndustries()
  commonStore.fetchLocations()
})

function save() {
  problemsStore.updateProblem(props.problem.id, {
    ...form,
    category_id: form.category_id || null,
    industry_id: form.industry_id || null,
    location_id: form.location_id || null,
    frequency: form.frequency || null,
    severity: form.severity || null,
  })
}
</script>

<template>
  <section>
    <h2 class="font-semibold mb-2">Structured Data</h2>
    <form class="flex flex-col gap-3" @submit.prevent="save">
      <div class="grid grid-cols-2 gap-3">
        <label class="flex flex-col gap-1 text-sm font-semibold" for="pd-title">
          Title
          <input id="pd-title" v-model="form.title" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold" for="pd-title-bn">
          Title (bn)
          <input id="pd-title-bn" v-model="form.title_bn" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
        </label>
      </div>
      <p v-if="problemsStore.errors.save.title" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.save.title[0] }}</p>

      <div class="grid grid-cols-2 gap-3">
        <label class="flex flex-col gap-1 text-sm font-semibold" for="pd-description">
          Description
          <textarea id="pd-description" v-model="form.description" rows="4" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold" for="pd-description-bn">
          Description (bn)
          <textarea id="pd-description-bn" v-model="form.description_bn" rows="4" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
        </label>
      </div>

      <div class="grid grid-cols-3 gap-3">
        <label class="flex flex-col gap-1 text-sm font-semibold" for="pd-category">
          Category
          <select id="pd-category" v-model="form.category_id" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="">—</option>
            <option v-for="category in commonStore.categories" :key="category.id" :value="category.id">{{ category.name }}</option>
          </select>
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold" for="pd-industry">
          Industry
          <select id="pd-industry" v-model="form.industry_id" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="">—</option>
            <option v-for="industry in commonStore.industries" :key="industry.id" :value="industry.id">{{ industry.name }}</option>
          </select>
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold" for="pd-location">
          Location
          <select id="pd-location" v-model="form.location_id" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="">—</option>
            <option v-for="location in commonStore.locations" :key="location.id" :value="location.id">{{ location.name }} ({{ location.type }})</option>
          </select>
        </label>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <label class="flex flex-col gap-1 text-sm font-semibold" for="pd-frequency">
          Frequency
          <select id="pd-frequency" v-model="form.frequency" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="">—</option>
            <option value="rarely">rarely</option>
            <option value="sometimes">sometimes</option>
            <option value="often">often</option>
            <option value="daily">daily</option>
          </select>
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold" for="pd-severity">
          Severity
          <select id="pd-severity" v-model="form.severity" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="">—</option>
            <option value="low">low</option>
            <option value="medium">medium</option>
            <option value="high">high</option>
            <option value="critical">critical</option>
          </select>
        </label>
      </div>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="pd-workaround">
        Current workaround
        <textarea id="pd-workaround" v-model="form.current_workaround" rows="2" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>

      <button
        type="submit"
        :disabled="problemsStore.loading.save"
        class="self-start rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ problemsStore.loading.save ? 'Saving…' : 'Save' }}
      </button>
    </form>
  </section>
</template>
