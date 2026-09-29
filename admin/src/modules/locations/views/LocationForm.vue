<script setup>
import { computed, onMounted, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useLocationsStore } from '../stores/locations'

const props = defineProps({
  id: { type: [String, Number], default: null },
})

const router = useRouter()
const locationsStore = useLocationsStore()
const isEdit = computed(() => props.id !== null)

// division has no parent; district's parent must be a division;
// upazila's parent must be a district — see docs/DATABASE_DESIGN.md.
const PARENT_TYPE_FOR = { division: null, district: 'division', upazila: 'district' }

const form = reactive({
  name: '',
  name_bn: '',
  slug: '',
  type: 'division',
  parent_id: '',
  status: 'active',
  sort_order: 0,
})

/** Only user-initiated type changes should clear the chosen parent. */
function handleTypeChange() {
  form.parent_id = ''
  const parentType = PARENT_TYPE_FOR[form.type]
  if (parentType) locationsStore.fetchParentOptions(parentType)
}

async function load() {
  locationsStore.errors.detail = ''
  locationsStore.current = null

  if (isEdit.value) {
    const result = await locationsStore.fetchLocation(props.id)
    if (result.success) {
      Object.assign(form, {
        name: result.data.name,
        name_bn: result.data.name_bn,
        slug: result.data.slug,
        type: result.data.type,
        parent_id: result.data.parent_id || '',
        status: result.data.status,
        sort_order: result.data.sort_order,
      })
    }
  }

  const parentType = PARENT_TYPE_FOR[form.type]
  if (parentType) await locationsStore.fetchParentOptions(parentType)
}

async function save() {
  const payload = { ...form, parent_id: form.parent_id || null, slug: form.slug || null }
  const result = isEdit.value
    ? await locationsStore.updateLocation(props.id, payload)
    : await locationsStore.createLocation(payload)

  if (result.success) router.push('/locations')
}

onMounted(load)
</script>

<template>
  <div>
    <p class="mb-4">
      <RouterLink to="/locations" class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded">
        &larr; Back to locations
      </RouterLink>
    </p>

    <h1 class="text-xl font-semibold mb-4">{{ isEdit ? 'Edit Location' : 'New Location' }}</h1>

    <p v-if="isEdit && locationsStore.loading.detail">Loading…</p>
    <p v-else-if="isEdit && locationsStore.errors.detail" class="text-red-600" role="alert">{{ locationsStore.errors.detail }}</p>

    <form v-else class="flex flex-col gap-3 max-w-lg" @submit.prevent="save">
      <label class="flex flex-col gap-1 text-sm font-semibold" for="loc-name">
        Name
        <input id="loc-name" v-model="form.name" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="locationsStore.errors.save.name" class="text-red-600 text-sm" role="alert">{{ locationsStore.errors.save.name[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="loc-name-bn">
        নাম (bn)
        <input id="loc-name-bn" v-model="form.name_bn" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="locationsStore.errors.save.name_bn" class="text-red-600 text-sm" role="alert">{{ locationsStore.errors.save.name_bn[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="loc-slug">
        Slug (optional — auto-generated from Name if left blank)
        <input id="loc-slug" v-model="form.slug" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="locationsStore.errors.save.slug" class="text-red-600 text-sm" role="alert">{{ locationsStore.errors.save.slug[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="loc-type">
        Type
        <select id="loc-type" v-model="form.type" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" @change="handleTypeChange">
          <option value="division">division</option>
          <option value="district">district</option>
          <option value="upazila">upazila</option>
        </select>
      </label>
      <p v-if="locationsStore.errors.save.type" class="text-red-600 text-sm" role="alert">{{ locationsStore.errors.save.type[0] }}</p>

      <label v-if="form.type !== 'division'" class="flex flex-col gap-1 text-sm font-semibold" for="loc-parent">
        Parent {{ PARENT_TYPE_FOR[form.type] }}
        <select id="loc-parent" v-model="form.parent_id" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
          <option value="">— Select —</option>
          <option v-for="parent in locationsStore.parentOptions" :key="parent.id" :value="parent.id">{{ parent.name }}</option>
        </select>
      </label>
      <p v-if="locationsStore.errors.save.parent_id" class="text-red-600 text-sm" role="alert">{{ locationsStore.errors.save.parent_id[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="loc-sort-order">
        Sort order
        <input id="loc-sort-order" v-model.number="form.sort_order" type="number" min="0" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="loc-status">
        Status
        <select id="loc-status" v-model="form.status" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
          <option value="active">active</option>
          <option value="inactive">inactive</option>
        </select>
      </label>

      <button
        type="submit"
        :disabled="locationsStore.loading.save"
        class="self-start rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ locationsStore.loading.save ? 'Saving…' : 'Save' }}
      </button>
    </form>
  </div>
</template>
