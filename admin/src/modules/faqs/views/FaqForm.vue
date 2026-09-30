<script setup>
import { computed, onMounted, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useFaqsStore } from '../stores/faqs'

const props = defineProps({
  id: { type: [String, Number], default: null },
})

const router = useRouter()
const faqsStore = useFaqsStore()
const isEdit = computed(() => props.id !== null)

const form = reactive({
  question: '',
  question_bn: '',
  answer: '',
  answer_bn: '',
  category: '',
  sort_order: 0,
  status: 'active',
})

async function load() {
  faqsStore.errors.detail = ''
  faqsStore.current = null

  if (isEdit.value) {
    const result = await faqsStore.fetchFaq(props.id)
    if (result.success) {
      Object.assign(form, {
        question: result.data.question,
        question_bn: result.data.question_bn,
        answer: result.data.answer,
        answer_bn: result.data.answer_bn,
        category: result.data.category || '',
        sort_order: result.data.sort_order,
        status: result.data.status,
      })
    }
  }
}

async function save() {
  const payload = { ...form, category: form.category || null }
  const result = isEdit.value
    ? await faqsStore.updateFaq(props.id, payload)
    : await faqsStore.createFaq(payload)

  if (result.success) router.push('/cms/faqs')
}

onMounted(load)
</script>

<template>
  <div>
    <p class="mb-4">
      <RouterLink to="/cms/faqs" class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded">
        &larr; Back to FAQs
      </RouterLink>
    </p>

    <h1 class="text-xl font-semibold mb-4">{{ isEdit ? 'Edit FAQ' : 'New FAQ' }}</h1>

    <p v-if="isEdit && faqsStore.loading.detail">Loading…</p>
    <p v-else-if="isEdit && faqsStore.errors.detail" class="text-red-600" role="alert">{{ faqsStore.errors.detail }}</p>

    <form v-else class="flex flex-col gap-3 max-w-lg" @submit.prevent="save">
      <label class="flex flex-col gap-1 text-sm font-semibold" for="faq-question">
        Question
        <input id="faq-question" v-model="form.question" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="faqsStore.errors.save.question" class="text-red-600 text-sm" role="alert">{{ faqsStore.errors.save.question[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="faq-question-bn">
        প্রশ্ন (bn)
        <input id="faq-question-bn" v-model="form.question_bn" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="faqsStore.errors.save.question_bn" class="text-red-600 text-sm" role="alert">{{ faqsStore.errors.save.question_bn[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="faq-answer">
        Answer
        <textarea id="faq-answer" v-model="form.answer" rows="4" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
      </label>
      <p v-if="faqsStore.errors.save.answer" class="text-red-600 text-sm" role="alert">{{ faqsStore.errors.save.answer[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="faq-answer-bn">
        উত্তর (bn)
        <textarea id="faq-answer-bn" v-model="form.answer_bn" rows="4" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
      </label>
      <p v-if="faqsStore.errors.save.answer_bn" class="text-red-600 text-sm" role="alert">{{ faqsStore.errors.save.answer_bn[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="faq-category">
        Category (optional grouping label)
        <input id="faq-category" v-model="form.category" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="faq-sort-order">
        Sort order
        <input id="faq-sort-order" v-model.number="form.sort_order" type="number" min="0" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="faq-status">
        Status
        <select id="faq-status" v-model="form.status" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
          <option value="active">active</option>
          <option value="inactive">inactive</option>
        </select>
      </label>

      <button
        type="submit"
        :disabled="faqsStore.loading.save"
        class="self-start rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ faqsStore.loading.save ? 'Saving…' : 'Save' }}
      </button>
    </form>
  </div>
</template>
