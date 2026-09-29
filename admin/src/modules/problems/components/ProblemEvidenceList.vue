<script setup>
import { reactive } from 'vue'
import { useProblemsStore } from '../stores/problems'

const props = defineProps({
  problemId: { type: [String, Number], required: true },
  evidence: { type: Array, default: () => [] },
})

const problemsStore = useProblemsStore()

const form = reactive({ type: 'experience', description: '', url: '' })

function add() {
  problemsStore.addEvidence(props.problemId, {
    type: form.type,
    description: form.description || null,
    url: form.url || null,
  })
  form.description = ''
  form.url = ''
}

function toggleStatus(item) {
  const next = item.status === 'visible' ? 'hidden' : 'visible'
  problemsStore.updateEvidenceStatus(props.problemId, item.id, next)
}
</script>

<template>
  <section>
    <h2 class="font-semibold mb-2">Evidence</h2>

    <ul v-if="evidence.length" class="flex flex-col gap-2 mb-3">
      <li v-for="item in evidence" :key="item.id" class="flex items-start justify-between gap-2 rounded-md border border-gray-200 p-2 text-sm">
        <div>
          <span class="mr-2 rounded-full bg-gray-100 px-2 py-0.5 text-xs">{{ item.type }}</span>
          <span class="mr-2 rounded-full px-2 py-0.5 text-xs" :class="item.status === 'visible' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-600'">{{ item.status }}</span>
          <p v-if="item.description">{{ item.description }}</p>
          <a v-if="item.url" :href="item.url" target="_blank" rel="noopener" class="text-emerald-700 hover:underline">{{ item.url }}</a>
        </div>
        <button
          type="button"
          :disabled="problemsStore.loading.evidenceStatus"
          class="shrink-0 rounded-md bg-gray-900 px-2 py-1 text-xs text-white hover:bg-gray-800 disabled:opacity-60"
          @click="toggleStatus(item)"
        >
          {{ item.status === 'visible' ? 'Hide' : 'Unhide' }}
        </button>
      </li>
    </ul>
    <p v-else class="text-sm text-gray-500 mb-3">No evidence yet.</p>

    <form class="flex flex-wrap gap-2" @submit.prevent="add">
      <select v-model="form.type" class="border border-gray-300 rounded-md px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="experience">experience</option>
        <option value="screenshot">screenshot</option>
        <option value="document">document</option>
        <option value="link">link</option>
        <option value="survey">survey</option>
      </select>
      <input
        v-model="form.url"
        type="text"
        placeholder="URL (for link type)"
        class="border border-gray-300 rounded-md px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />
      <input
        v-model="form.description"
        type="text"
        placeholder="Description"
        class="flex-1 min-w-[10rem] border border-gray-300 rounded-md px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
      />
      <button
        type="submit"
        :disabled="problemsStore.loading.evidenceAdd"
        class="rounded-md bg-gray-900 px-3 py-1 text-sm text-white hover:bg-gray-800 disabled:opacity-60"
      >
        Add
      </button>
    </form>
  </section>
</template>
