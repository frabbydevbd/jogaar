<script setup>
import { computed, onMounted, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useCategoriesStore } from '../stores/categories'

const props = defineProps({
  id: { type: [String, Number], default: null },
})

const router = useRouter()
const categoriesStore = useCategoriesStore()
const isEdit = computed(() => props.id !== null)

const form = reactive({
  name: '',
  name_bn: '',
  slug: '',
  description: '',
  description_bn: '',
  icon: '',
  parent_id: '',
  status: 'active',
  sort_order: 0,
})

const availableParents = computed(() =>
  categoriesStore.roots.filter((c) => c.id !== Number(props.id)),
)

async function load() {
  // Stores persist across navigation — a stale detail error/loading flag
  // from a previous visit to this store must not leak into a fresh "New"
  // form.
  categoriesStore.errors.detail = ''
  categoriesStore.current = null

  await categoriesStore.fetchRootCategories()

  if (isEdit.value) {
    const result = await categoriesStore.fetchCategory(props.id)
    if (result.success) {
      Object.assign(form, {
        name: result.data.name,
        name_bn: result.data.name_bn,
        slug: result.data.slug,
        description: result.data.description || '',
        description_bn: result.data.description_bn || '',
        icon: result.data.icon || '',
        parent_id: result.data.parent_id || '',
        status: result.data.status,
        sort_order: result.data.sort_order,
      })
    }
  }
}

async function save() {
  const payload = { ...form, parent_id: form.parent_id || null, slug: form.slug || null }
  const result = isEdit.value
    ? await categoriesStore.updateCategory(props.id, payload)
    : await categoriesStore.createCategory(payload)

  if (result.success) router.push('/categories')
}

onMounted(load)
</script>

<template>
  <div>
    <p class="mb-4">
      <RouterLink to="/categories" class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded">
        &larr; Back to categories
      </RouterLink>
    </p>

    <h1 class="text-xl font-semibold mb-4">{{ isEdit ? 'Edit Category' : 'New Category' }}</h1>

    <p v-if="isEdit && categoriesStore.loading.detail">Loading…</p>
    <p v-else-if="isEdit && categoriesStore.errors.detail" class="text-red-600" role="alert">{{ categoriesStore.errors.detail }}</p>

    <form v-else class="flex flex-col gap-3 max-w-lg" @submit.prevent="save">
      <label class="flex flex-col gap-1 text-sm font-semibold" for="cat-name">
        Name
        <input id="cat-name" v-model="form.name" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="categoriesStore.errors.save.name" class="text-red-600 text-sm" role="alert">{{ categoriesStore.errors.save.name[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="cat-name-bn">
        নাম (bn)
        <input id="cat-name-bn" v-model="form.name_bn" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="categoriesStore.errors.save.name_bn" class="text-red-600 text-sm" role="alert">{{ categoriesStore.errors.save.name_bn[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="cat-slug">
        Slug (optional — auto-generated from Name if left blank)
        <input id="cat-slug" v-model="form.slug" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="categoriesStore.errors.save.slug" class="text-red-600 text-sm" role="alert">{{ categoriesStore.errors.save.slug[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="cat-parent">
        Parent category (optional — subcategories only, two levels max)
        <select id="cat-parent" v-model="form.parent_id" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
          <option value="">— None (top level) —</option>
          <option v-for="parent in availableParents" :key="parent.id" :value="parent.id">{{ parent.name }}</option>
        </select>
      </label>
      <p v-if="categoriesStore.errors.save.parent_id" class="text-red-600 text-sm" role="alert">{{ categoriesStore.errors.save.parent_id[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="cat-description">
        Description
        <textarea id="cat-description" v-model="form.description" rows="2" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="cat-description-bn">
        বর্ণনা (bn)
        <textarea id="cat-description-bn" v-model="form.description_bn" rows="2" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="cat-icon">
        Icon (optional)
        <input id="cat-icon" v-model="form.icon" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="cat-sort-order">
        Sort order
        <input id="cat-sort-order" v-model.number="form.sort_order" type="number" min="0" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="cat-status">
        Status
        <select id="cat-status" v-model="form.status" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
          <option value="active">active</option>
          <option value="inactive">inactive</option>
        </select>
      </label>

      <button
        type="submit"
        :disabled="categoriesStore.loading.save"
        class="self-start rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ categoriesStore.loading.save ? 'Saving…' : 'Save' }}
      </button>
    </form>
  </div>
</template>
