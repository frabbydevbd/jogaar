<script setup>
import { computed, onMounted, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useIndustriesStore } from '../stores/industries'

const props = defineProps({
  id: { type: [String, Number], default: null },
})

const router = useRouter()
const industriesStore = useIndustriesStore()
const isEdit = computed(() => props.id !== null)

const form = reactive({
  name: '',
  name_bn: '',
  slug: '',
  description: '',
  description_bn: '',
  status: 'active',
  sort_order: 0,
})

async function load() {
  industriesStore.errors.detail = ''
  industriesStore.current = null

  if (!isEdit.value) return

  const result = await industriesStore.fetchIndustry(props.id)
  if (result.success) {
    Object.assign(form, {
      name: result.data.name,
      name_bn: result.data.name_bn,
      slug: result.data.slug,
      description: result.data.description || '',
      description_bn: result.data.description_bn || '',
      status: result.data.status,
      sort_order: result.data.sort_order,
    })
  }
}

async function save() {
  const payload = { ...form, slug: form.slug || null }
  const result = isEdit.value
    ? await industriesStore.updateIndustry(props.id, payload)
    : await industriesStore.createIndustry(payload)

  if (result.success) router.push('/industries')
}

onMounted(load)
</script>

<template>
  <div>
    <p class="mb-4">
      <RouterLink to="/industries" class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded">
        &larr; Back to industries
      </RouterLink>
    </p>

    <h1 class="text-xl font-semibold mb-4">{{ isEdit ? 'Edit Industry' : 'New Industry' }}</h1>

    <p v-if="isEdit && industriesStore.loading.detail">Loading…</p>
    <p v-else-if="isEdit && industriesStore.errors.detail" class="text-red-600" role="alert">{{ industriesStore.errors.detail }}</p>

    <form v-else class="flex flex-col gap-3 max-w-lg" @submit.prevent="save">
      <label class="flex flex-col gap-1 text-sm font-semibold" for="ind-name">
        Name
        <input id="ind-name" v-model="form.name" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="industriesStore.errors.save.name" class="text-red-600 text-sm" role="alert">{{ industriesStore.errors.save.name[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="ind-name-bn">
        নাম (bn)
        <input id="ind-name-bn" v-model="form.name_bn" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="industriesStore.errors.save.name_bn" class="text-red-600 text-sm" role="alert">{{ industriesStore.errors.save.name_bn[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="ind-slug">
        Slug (optional — auto-generated from Name if left blank)
        <input id="ind-slug" v-model="form.slug" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="industriesStore.errors.save.slug" class="text-red-600 text-sm" role="alert">{{ industriesStore.errors.save.slug[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="ind-description">
        Description
        <textarea id="ind-description" v-model="form.description" rows="2" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="ind-description-bn">
        বর্ণনা (bn)
        <textarea id="ind-description-bn" v-model="form.description_bn" rows="2" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="ind-sort-order">
        Sort order
        <input id="ind-sort-order" v-model.number="form.sort_order" type="number" min="0" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="ind-status">
        Status
        <select id="ind-status" v-model="form.status" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
          <option value="active">active</option>
          <option value="inactive">inactive</option>
        </select>
      </label>

      <button
        type="submit"
        :disabled="industriesStore.loading.save"
        class="self-start rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ industriesStore.loading.save ? 'Saving…' : 'Save' }}
      </button>
    </form>
  </div>
</template>
