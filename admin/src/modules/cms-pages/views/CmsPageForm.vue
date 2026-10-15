<script setup>
import { computed, defineAsyncComponent, h, onMounted, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useCmsPagesStore } from '../stores/cmsPages'

// CKEditor (+ its stylesheet) is ~85% of the admin bundle and only this
// form uses it — loaded as its own chunk on first visit here, not with
// every admin page. delay: 0 shows the placeholder immediately instead of
// an empty gap that the editor then pushes open.
const editorBox = 'min-h-[160px] rounded-md border border-gray-300 px-3 py-2 text-sm font-normal'
const RichTextEditor = defineAsyncComponent({
  loader: () => import('../../../components/ui/RichTextEditor.vue'),
  delay: 0,
  loadingComponent: { render: () => h('div', { class: `${editorBox} text-gray-400` }, 'Loading editor…') },
  errorComponent: { render: () => h('div', { class: `${editorBox} text-red-600`, role: 'alert' }, 'The editor failed to load — reload the page to try again.') },
})

const props = defineProps({
  id: { type: [String, Number], default: null },
})

const router = useRouter()
const cmsPagesStore = useCmsPagesStore()
const isEdit = computed(() => props.id !== null)

const form = reactive({
  title: '',
  title_bn: '',
  slug: '',
  body: '',
  body_bn: '',
  meta_title: '',
  meta_description: '',
  status: 'draft',
})

async function load() {
  cmsPagesStore.errors.detail = ''
  cmsPagesStore.current = null

  if (isEdit.value) {
    const result = await cmsPagesStore.fetchPage(props.id)
    if (result.success) {
      Object.assign(form, {
        title: result.data.title,
        title_bn: result.data.title_bn,
        slug: result.data.slug,
        body: result.data.body,
        body_bn: result.data.body_bn,
        meta_title: result.data.meta_title || '',
        meta_description: result.data.meta_description || '',
        status: result.data.status,
      })
    }
  }
}

async function save() {
  const payload = { ...form, slug: form.slug || null }
  const result = isEdit.value
    ? await cmsPagesStore.updatePage(props.id, payload)
    : await cmsPagesStore.createPage(payload)

  if (result.success) router.push('/cms/pages')
}

onMounted(load)
</script>

<template>
  <div>
    <p class="mb-4">
      <RouterLink to="/cms/pages" class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded">
        &larr; Back to pages
      </RouterLink>
    </p>

    <h1 class="text-xl font-semibold mb-4">{{ isEdit ? 'Edit Page' : 'New Page' }}</h1>

    <p v-if="isEdit && cmsPagesStore.loading.detail">Loading…</p>
    <p v-else-if="isEdit && cmsPagesStore.errors.detail" class="text-red-600" role="alert">{{ cmsPagesStore.errors.detail }}</p>

    <form v-else class="flex flex-col gap-3 max-w-4xl" @submit.prevent="save">
      <label class="flex flex-col gap-1 text-sm font-semibold" for="page-title">
        Title
        <input id="page-title" v-model="form.title" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="cmsPagesStore.errors.save.title" class="text-red-600 text-sm" role="alert">{{ cmsPagesStore.errors.save.title[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="page-title-bn">
        শিরোনাম (bn)
        <input id="page-title-bn" v-model="form.title_bn" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="cmsPagesStore.errors.save.title_bn" class="text-red-600 text-sm" role="alert">{{ cmsPagesStore.errors.save.title_bn[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="page-slug">
        Slug (optional — auto-generated from Title if left blank)
        <input id="page-slug" v-model="form.slug" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="cmsPagesStore.errors.save.slug" class="text-red-600 text-sm" role="alert">{{ cmsPagesStore.errors.save.slug[0] }}</p>

      <div class="flex flex-col gap-1 text-sm font-semibold">
        Body
        <RichTextEditor v-model="form.body" />
      </div>
      <p v-if="cmsPagesStore.errors.save.body" class="text-red-600 text-sm" role="alert">{{ cmsPagesStore.errors.save.body[0] }}</p>

      <div class="flex flex-col gap-1 text-sm font-semibold">
        বডি (bn)
        <RichTextEditor v-model="form.body_bn" />
      </div>
      <p v-if="cmsPagesStore.errors.save.body_bn" class="text-red-600 text-sm" role="alert">{{ cmsPagesStore.errors.save.body_bn[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="page-meta-title">
        Meta title (optional)
        <input id="page-meta-title" v-model="form.meta_title" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="page-meta-description">
        Meta description (optional)
        <input id="page-meta-description" v-model="form.meta_description" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="page-status">
        Status
        <select id="page-status" v-model="form.status" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
          <option value="draft">draft</option>
          <option value="published">published</option>
        </select>
      </label>

      <button
        type="submit"
        :disabled="cmsPagesStore.loading.save"
        class="self-start rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ cmsPagesStore.loading.save ? 'Saving…' : 'Save' }}
      </button>
    </form>
  </div>
</template>
