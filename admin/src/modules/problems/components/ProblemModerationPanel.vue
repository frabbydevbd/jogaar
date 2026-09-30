<script setup>
import { ref } from 'vue'
import { useProblemsStore } from '../stores/problems'

const props = defineProps({
  problem: { type: Object, required: true },
})

const problemsStore = useProblemsStore()
const rejectReason = ref('')
const mergeTargetId = ref('')

function publish() {
  problemsStore.updateStatus(props.problem.id, 'published')
}

function reject() {
  problemsStore.updateStatus(props.problem.id, 'rejected', rejectReason.value)
}

function archive() {
  problemsStore.updateStatus(props.problem.id, 'archived')
}

function toggleFeatured() {
  problemsStore.updateFeatured(props.problem.id, !props.problem.is_featured)
}

async function merge() {
  const result = await problemsStore.merge(props.problem.id, Number(mergeTargetId.value))
  if (result.success) mergeTargetId.value = ''
}
</script>

<template>
  <section class="rounded-md border border-gray-200 p-3">
    <h2 class="font-semibold mb-2">Moderation</h2>

    <!-- Aggregate counts only — see docs/PROBLEM_VALIDATION_DESIGN.md §15:
         no admin validations list/queue, just this read-only summary. -->
    <dl v-if="problem.validation_summary" class="mb-3 flex flex-wrap gap-4 text-sm">
      <div>
        <dt class="text-gray-500">Have problem</dt>
        <dd class="font-semibold">{{ problem.validation_summary.have_problem }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Need solution</dt>
        <dd class="font-semibold">{{ problem.validation_summary.need_solution }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">Willing to pay</dt>
        <dd class="font-semibold">{{ problem.validation_summary.willing_to_pay }}</dd>
      </div>
    </dl>

    <!-- Dynamically computed, admin-only demand-intelligence numbers — see
         docs/PROBLEM_OPPORTUNITY_DESIGN.md §4/§7. Plain labeled numbers,
         deliberately no badge/color/threshold label (not a disguised score). -->
    <p v-if="problem.unique_validators !== undefined" class="mb-3 text-sm text-gray-700">
      {{ problem.unique_validators }} unique people gave a signal on this problem
      <template v-if="problem.multi_signal_count">
        &mdash; {{ problem.multi_signal_count }} of them gave multiple signals.
      </template>
    </p>

    <div v-if="problem.status === 'pending_review'" class="flex flex-col gap-2">
      <button
        type="button"
        :disabled="problemsStore.loading.status"
        class="self-start rounded-md bg-emerald-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-60"
        @click="publish"
      >
        Approve &amp; Publish
      </button>

      <div class="flex flex-wrap items-center gap-2">
        <input
          v-model="rejectReason"
          type="text"
          placeholder="Rejection reason"
          class="border border-gray-300 rounded-md px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
        />
        <button
          type="button"
          :disabled="problemsStore.loading.status || !rejectReason"
          class="rounded-md bg-red-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-60"
          @click="reject"
        >
          Reject
        </button>
      </div>
      <p v-if="problemsStore.errors.status.reason" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.status.reason[0] }}</p>

      <!-- Alternative outcome to Approve/Reject, only while pending_review
           — see docs/PROBLEM_DOMAIN_DESIGN.md §10. A plain number input for
           the canonical problem's id; no search/autocomplete picker in v1. -->
      <div class="flex flex-wrap items-center gap-2 mt-2 pt-2 border-t border-gray-100">
        <input
          v-model="mergeTargetId"
          type="number"
          min="1"
          placeholder="Canonical problem ID"
          class="border border-gray-300 rounded-md px-2 py-1 text-sm w-40 focus:outline-none focus:ring-2 focus:ring-emerald-500"
        />
        <button
          type="button"
          :disabled="problemsStore.loading.merge || !mergeTargetId"
          class="rounded-md bg-amber-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-60"
          @click="merge"
        >
          Merge into Duplicate
        </button>
      </div>
      <p v-if="problemsStore.errors.merge.duplicate_of_id" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.merge.duplicate_of_id[0] }}</p>
      <p v-else-if="problemsStore.errors.merge.status" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.merge.status[0] }}</p>
    </div>

    <div v-else-if="problem.status === 'published'" class="flex flex-wrap items-center gap-2">
      <button
        type="button"
        :disabled="problemsStore.loading.status"
        class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-60"
        @click="archive"
      >
        Archive
      </button>

      <!-- Independent of lifecycle status — a plain toggle, not a status
           transition. See docs/PROBLEM_DOMAIN_DESIGN.md. -->
      <button
        type="button"
        :disabled="problemsStore.loading.featured"
        class="rounded-md border border-emerald-600 px-4 py-1.5 text-sm font-medium text-emerald-700 hover:bg-emerald-50 disabled:opacity-60"
        @click="toggleFeatured"
      >
        {{ problem.is_featured ? 'Unfeature' : 'Feature' }}
      </button>
    </div>

    <p v-else class="text-sm text-gray-500">
      No moderation action available for a "{{ problem.status }}" problem.
    </p>

    <p v-if="problemsStore.errors.status.status" class="text-red-600 text-sm mt-2" role="alert">{{ problemsStore.errors.status.status[0] }}</p>
  </section>
</template>
