<script setup>
import { onMounted } from 'vue'
import { useProblemsStore } from '../stores/problems'

const props = defineProps({
  problemId: { type: [String, Number], required: true },
})

const problemsStore = useProblemsStore()

onMounted(() => problemsStore.fetchComments(props.problemId))

function toggleStatus(comment) {
  const next = comment.status === 'visible' ? 'hidden' : 'visible'
  problemsStore.updateCommentStatus(props.problemId, comment.id, next)
}
</script>

<template>
  <section>
    <h2 class="font-semibold mb-2">Comments</h2>

    <p v-if="problemsStore.errors.comments" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.comments }}</p>
    <p v-else-if="!problemsStore.loading.comments && !problemsStore.comments.length" class="text-sm text-gray-500">No comments yet.</p>

    <ul v-else class="flex flex-col gap-2 text-sm">
      <li v-for="comment in problemsStore.comments" :key="comment.id" class="rounded-md border border-gray-200 p-2">
        <div class="flex items-start justify-between gap-2">
          <div>
            <span class="mr-2 rounded-full px-2 py-0.5 text-xs" :class="comment.status === 'visible' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-600'">{{ comment.status }}</span>
            <span class="font-medium">{{ comment.user.name }}</span>
            <p class="mt-1">{{ comment.body }}</p>
          </div>
          <button
            type="button"
            :disabled="problemsStore.loading.commentStatus"
            class="shrink-0 rounded-md bg-gray-900 px-2 py-1 text-xs text-white hover:bg-gray-800 disabled:opacity-60"
            @click="toggleStatus(comment)"
          >
            {{ comment.status === 'visible' ? 'Hide' : 'Unhide' }}
          </button>
        </div>

        <ul v-if="comment.replies?.length" class="mt-2 ml-4 flex flex-col gap-2 border-l border-gray-100 pl-3">
          <li v-for="reply in comment.replies" :key="reply.id" class="flex items-start justify-between gap-2">
            <div>
              <span class="mr-2 rounded-full px-2 py-0.5 text-xs" :class="reply.status === 'visible' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-600'">{{ reply.status }}</span>
              <span class="font-medium">{{ reply.user.name }}</span>
              <p class="mt-1">{{ reply.body }}</p>
            </div>
            <button
              type="button"
              :disabled="problemsStore.loading.commentStatus"
              class="shrink-0 rounded-md bg-gray-900 px-2 py-1 text-xs text-white hover:bg-gray-800 disabled:opacity-60"
              @click="toggleStatus(reply)"
            >
              {{ reply.status === 'visible' ? 'Hide' : 'Unhide' }}
            </button>
          </li>
        </ul>
      </li>
    </ul>
  </section>
</template>
