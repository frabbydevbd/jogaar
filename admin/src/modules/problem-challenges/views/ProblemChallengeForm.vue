<script setup>
import { computed, onMounted, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useProblemChallengesStore } from '../stores/problemChallenges'

const props = defineProps({
  id: { type: [String, Number], default: null },
})

const router = useRouter()
const problemChallengesStore = useProblemChallengesStore()
const isEdit = computed(() => props.id !== null)

const form = reactive({
  problem_id: '',
  title: '',
  title_bn: '',
  intro: '',
  intro_bn: '',
  starts_at: '',
  ends_at: '',
  sort_order: 0,
  status: 'inactive',
})

async function load() {
  problemChallengesStore.errors.detail = ''
  problemChallengesStore.current = null

  if (isEdit.value) {
    const result = await problemChallengesStore.fetchChallenge(props.id)
    if (result.success) {
      Object.assign(form, {
        problem_id: result.data.problem?.id ?? '',
        title: result.data.title || '',
        title_bn: result.data.title_bn || '',
        intro: result.data.intro || '',
        intro_bn: result.data.intro_bn || '',
        starts_at: result.data.starts_at ? result.data.starts_at.slice(0, 16) : '',
        ends_at: result.data.ends_at ? result.data.ends_at.slice(0, 16) : '',
        sort_order: result.data.sort_order,
        status: result.data.status,
      })
    }
  }
}

async function save() {
  // Blank optional fields must be sent as null, not an empty string — the
  // backend's "fall back to the Problem's own title/description" logic
  // (CanYouSolveThisController::show()) relies on a real null, and
  // `ends_at`'s own `nullable|date` rule rejects an empty string outright.
  const payload = {
    problem_id: form.problem_id,
    title: form.title || null,
    title_bn: form.title_bn || null,
    intro: form.intro || null,
    intro_bn: form.intro_bn || null,
    starts_at: form.starts_at || null,
    ends_at: form.ends_at || null,
    sort_order: form.sort_order,
    status: form.status,
  }

  const result = isEdit.value
    ? await problemChallengesStore.updateChallenge(props.id, payload)
    : await problemChallengesStore.createChallenge(payload)

  if (result.success) router.push('/problem-challenges')
}

onMounted(load)
</script>

<template>
  <div>
    <p class="mb-4">
      <RouterLink to="/problem-challenges" class="text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-500 rounded">
        &larr; Back to challenges
      </RouterLink>
    </p>

    <h1 class="text-xl font-semibold mb-4">{{ isEdit ? 'Edit Challenge' : 'New Challenge' }}</h1>

    <p v-if="isEdit && problemChallengesStore.loading.detail">Loading…</p>
    <p v-else-if="isEdit && problemChallengesStore.errors.detail" class="text-red-600" role="alert">{{ problemChallengesStore.errors.detail }}</p>

    <form v-else class="flex flex-col gap-3 max-w-xl" @submit.prevent="save">
      <label class="flex flex-col gap-1 text-sm font-semibold" for="challenge-problem-id">
        Problem ID (must be a published problem)
        <input
          id="challenge-problem-id"
          v-model="form.problem_id"
          type="number"
          min="1"
          required
          class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"
        />
      </label>
      <p v-if="problemChallengesStore.errors.save.problem_id" class="text-red-600 text-sm" role="alert">{{ problemChallengesStore.errors.save.problem_id[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="challenge-title">
        Custom title (optional — falls back to the problem's own title)
        <input id="challenge-title" v-model="form.title" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="challenge-title-bn">
        শিরোনাম (bn, optional)
        <input id="challenge-title-bn" v-model="form.title_bn" type="text" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="challenge-intro">
        Custom intro (optional — falls back to the problem's own description)
        <textarea id="challenge-intro" v-model="form.intro" rows="4" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="challenge-intro-bn">
        ভূমিকা (bn, optional)
        <textarea id="challenge-intro-bn" v-model="form.intro_bn" rows="4" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
      </label>

      <div class="grid grid-cols-2 gap-3">
        <label class="flex flex-col gap-1 text-sm font-semibold" for="challenge-starts-at">
          Starts at (optional)
          <input id="challenge-starts-at" v-model="form.starts_at" type="datetime-local" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold" for="challenge-ends-at">
          Ends at (optional)
          <input id="challenge-ends-at" v-model="form.ends_at" type="datetime-local" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
        </label>
      </div>
      <p v-if="problemChallengesStore.errors.save.ends_at" class="text-red-600 text-sm" role="alert">{{ problemChallengesStore.errors.save.ends_at[0] }}</p>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="challenge-sort-order">
        Sort order (lower shows first when multiple are active)
        <input id="challenge-sort-order" v-model.number="form.sort_order" type="number" min="0" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      </label>

      <label class="flex flex-col gap-1 text-sm font-semibold" for="challenge-status">
        Status
        <select id="challenge-status" v-model="form.status" class="font-normal border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500">
          <option value="inactive">inactive</option>
          <option value="active">active</option>
        </select>
      </label>

      <button
        type="submit"
        :disabled="problemChallengesStore.loading.save"
        class="self-start rounded-md bg-emerald-600 px-5 py-2 font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
      >
        {{ problemChallengesStore.loading.save ? 'Saving…' : 'Save' }}
      </button>
    </form>
  </div>
</template>
