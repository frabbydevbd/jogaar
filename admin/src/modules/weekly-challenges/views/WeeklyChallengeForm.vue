<script setup>
import { computed, onMounted, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useWeeklyChallengesStore } from '../stores/weeklyChallenges'

const props = defineProps({
  id: { type: [String, Number], default: null },
})

const router = useRouter()
const weeklyChallengesStore = useWeeklyChallengesStore()
const isEdit = computed(() => props.id !== null)

const form = reactive({
  problem_id: '',
  title: '',
  title_bn: '',
  description: '',
  description_bn: '',
  week_start: '',
  week_end: '',
  sort_order: 0,
  status: 'draft',
})

async function load() {
  weeklyChallengesStore.errors.detail = ''
  weeklyChallengesStore.current = null

  if (isEdit.value) {
    const result = await weeklyChallengesStore.fetchChallenge(props.id)
    if (result.success) {
      Object.assign(form, {
        problem_id: result.data.problem?.id ?? '',
        title: result.data.title || '',
        title_bn: result.data.title_bn || '',
        description: result.data.description || '',
        description_bn: result.data.description_bn || '',
        week_start: result.data.week_start || '',
        week_end: result.data.week_end || '',
        sort_order: result.data.sort_order,
        status: result.data.status,
      })
    }
  }
}

async function save() {
  const payload = {
    problem_id: form.problem_id,
    title: form.title,
    title_bn: form.title_bn,
    description: form.description || null,
    description_bn: form.description_bn || null,
    week_start: form.week_start,
    week_end: form.week_end,
    sort_order: form.sort_order,
    status: form.status,
  }

  const result = isEdit.value
    ? await weeklyChallengesStore.updateChallenge(props.id, payload)
    : await weeklyChallengesStore.createChallenge(payload)

  if (result.success) router.push('/weekly-challenges')
}

onMounted(load)
</script>

<template>
  <div>
    <p class="mb-4">
      <RouterLink to="/weekly-challenges" class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded">
        &larr; Back to weekly challenges
      </RouterLink>
    </p>

    <h1 class="text-xl font-semibold mb-4">{{ isEdit ? 'Edit Weekly Challenge' : 'New Weekly Challenge' }}</h1>

    <p v-if="isEdit && weeklyChallengesStore.loading.detail">Loading…</p>
    <p v-else-if="isEdit && weeklyChallengesStore.errors.detail" class="text-red-600" role="alert">{{ weeklyChallengesStore.errors.detail }}</p>

    <form v-else class="flex flex-col gap-3 max-w-xl" @submit.prevent="save">
      <label class="flex flex-col gap-1 text-sm font-semibold" for="weekly-challenge-problem-id">
        Problem ID (must be a published problem)
        <input
          id="weekly-challenge-problem-id"
          v-model="form.problem_id"
          type="number"
          min="1"
          required
          class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"
        />
      </label>
      <p v-if="weeklyChallengesStore.errors.save.problem_id" class="text-red-600 text-sm" role="alert">{{ weeklyChallengesStore.errors.save.problem_id[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="weekly-challenge-title">
        Title
        <input id="weekly-challenge-title" v-model="form.title" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="weeklyChallengesStore.errors.save.title" class="text-red-600 text-sm" role="alert">{{ weeklyChallengesStore.errors.save.title[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="weekly-challenge-title-bn">
        শিরোনাম (bn)
        <input id="weekly-challenge-title-bn" v-model="form.title_bn" type="text" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>
      <p v-if="weeklyChallengesStore.errors.save.title_bn" class="text-red-600 text-sm" role="alert">{{ weeklyChallengesStore.errors.save.title_bn[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="weekly-challenge-description">
        Description (optional)
        <textarea id="weekly-challenge-description" v-model="form.description" rows="4" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="weekly-challenge-description-bn">
        বর্ণনা (bn, optional)
        <textarea id="weekly-challenge-description-bn" v-model="form.description_bn" rows="4" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
      </label>

      <div class="grid grid-cols-2 gap-3">
        <label class="flex flex-col gap-1 text-sm font-semibold" for="weekly-challenge-week-start">
          Week start
          <input id="weekly-challenge-week-start" v-model="form.week_start" type="date" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold" for="weekly-challenge-week-end">
          Week end
          <input id="weekly-challenge-week-end" v-model="form.week_end" type="date" required class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
        </label>
      </div>
      <p v-if="weeklyChallengesStore.errors.save.week_start" class="text-red-600 text-sm" role="alert">{{ weeklyChallengesStore.errors.save.week_start[0] }}</p>
      <p v-if="weeklyChallengesStore.errors.save.week_end" class="text-red-600 text-sm" role="alert">{{ weeklyChallengesStore.errors.save.week_end[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="weekly-challenge-sort-order">
        Sort order
        <input id="weekly-challenge-sort-order" v-model.number="form.sort_order" type="number" min="0" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="weekly-challenge-status">
        Status
        <select id="weekly-challenge-status" v-model="form.status" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
          <option value="draft">draft</option>
          <option value="active">active</option>
          <option value="archived">archived</option>
        </select>
      </label>

      <button
        type="submit"
        :disabled="weeklyChallengesStore.loading.save"
        class="self-start rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ weeklyChallengesStore.loading.save ? 'Saving…' : 'Save' }}
      </button>
    </form>
  </div>
</template>
