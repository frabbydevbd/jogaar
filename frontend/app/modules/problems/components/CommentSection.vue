<script setup>
/**
 * Comments on a Problem — see docs/COMMENT_DOMAIN_DESIGN.md §11. Identity
 * is public for every viewer (§8) — no anonymous variant to branch on.
 * Self-commenting is allowed (§3), so no is_own_problem-style hiding here
 * (unlike ValidationButtons.vue/SolutionSignalButtons.vue). One level of
 * replies only (§4) — the reply form only ever appears on a top-level
 * comment, never on a reply itself.
 */
const { t, locale } = useI18n()
const route = useRoute()
const authStore = useAuthStore()
const problemsStore = useProblemsStore()

const props = defineProps({
  problem: { type: Object, required: true },
})

const loginLink = computed(() => `/login?redirect=${encodeURIComponent(route.fullPath)}`)

const newCommentBody = ref('')
const replyingToId = ref(null)
const replyBody = ref('')
const editingId = ref(null)
const editBody = ref('')
const authRequired = ref(false)

function isOwnComment(comment) {
  return !!authStore.user && authStore.user.id === comment.user?.id
}

function formatDate(value) {
  if (!value) return ''
  return new Date(value).toLocaleDateString(locale.value === 'bn' ? 'bn-BD' : 'en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  })
}

function requireAuth() {
  if (!authStore.isAuthenticated) {
    authRequired.value = true
    return false
  }
  authRequired.value = false
  return true
}

async function submitTopLevel() {
  if (!requireAuth()) return

  const result = await problemsStore.postComment(props.problem.id, { body: newCommentBody.value })
  if (result.success) newCommentBody.value = ''
}

function startReply(commentId) {
  if (!requireAuth()) return
  replyingToId.value = commentId
  replyBody.value = ''
}

async function submitReply(parentId) {
  const result = await problemsStore.postComment(props.problem.id, { body: replyBody.value, parentId })
  if (result.success) {
    replyingToId.value = null
    replyBody.value = ''
  }
}

function startEdit(comment) {
  editingId.value = comment.id
  editBody.value = comment.body
}

async function submitEdit(commentId) {
  const result = await problemsStore.updateComment(props.problem.id, commentId, editBody.value)
  if (result.success) editingId.value = null
}

function remove(commentId) {
  problemsStore.deleteComment(props.problem.id, commentId)
}
</script>

<template>
  <section>
    <h2 class="font-semibold mb-3">{{ t('problems.comments.section_title') }}</h2>

    <p v-if="problemsStore.errors.comments" class="text-red-600 text-sm" role="alert">{{ problemsStore.errors.comments }}</p>
    <p v-else-if="!problemsStore.loading.comments && !problemsStore.comments.length" class="text-sm text-gray-500">
      {{ t('problems.comments.none_yet') }}
    </p>

    <ul v-else class="flex flex-col gap-3 mb-4">
      <li v-for="comment in problemsStore.comments" :key="comment.id" class="rounded-md border border-gray-200 p-3">
        <template v-if="editingId === comment.id">
          <form class="flex flex-col gap-2" @submit.prevent="submitEdit(comment.id)">
            <textarea
              v-model="editBody"
              rows="2"
              maxlength="2000"
              class="border border-gray-300 rounded-md px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
            />
            <p v-if="problemsStore.errors.updateComment.body" class="text-red-600 text-xs" role="alert">
              {{ problemsStore.errors.updateComment.body[0] }}
            </p>
            <div class="flex gap-2">
              <button
                type="submit"
                :disabled="problemsStore.loading.updateComment || !editBody"
                class="rounded-md bg-gray-900 px-3 py-1 text-xs text-white hover:bg-gray-800 disabled:opacity-60"
              >
                {{ t('problems.comments.save_button') }}
              </button>
              <button
                type="button"
                class="rounded-md border border-gray-300 px-3 py-1 text-xs text-gray-700 hover:border-gray-500"
                @click="editingId = null"
              >
                {{ t('problems.comments.cancel_button') }}
              </button>
            </div>
          </form>
        </template>

        <template v-else>
          <p class="whitespace-pre-line text-sm">{{ comment.body }}</p>
          <p class="mt-1 text-xs text-gray-500">
            {{ t('problems.comments.by', { name: comment.user.name }) }} &middot; {{ formatDate(comment.created_at) }}
          </p>

          <div class="mt-1 flex gap-3 text-xs">
            <button type="button" class="text-gray-600 hover:text-secondary" @click="startReply(comment.id)">
              {{ t('problems.comments.reply_button') }}
            </button>
            <template v-if="isOwnComment(comment)">
              <button type="button" class="text-gray-600 hover:text-secondary" @click="startEdit(comment)">
                {{ t('problems.comments.edit_button') }}
              </button>
              <button type="button" class="text-red-600 hover:text-red-800" @click="remove(comment.id)">
                {{ t('problems.comments.delete_button') }}
              </button>
            </template>
          </div>
        </template>

        <!-- One level of replies only (§4) — no reply affordance on a reply itself. -->
        <ul v-if="comment.replies?.length" class="mt-3 ml-4 flex flex-col gap-2 border-l border-gray-100 pl-3">
          <li v-for="reply in comment.replies" :key="reply.id" class="text-sm">
            <template v-if="editingId === reply.id">
              <form class="flex flex-col gap-2" @submit.prevent="submitEdit(reply.id)">
                <textarea
                  v-model="editBody"
                  rows="2"
                  maxlength="2000"
                  class="border border-gray-300 rounded-md px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
                />
                <div class="flex gap-2">
                  <button
                    type="submit"
                    :disabled="problemsStore.loading.updateComment || !editBody"
                    class="rounded-md bg-gray-900 px-3 py-1 text-xs text-white hover:bg-gray-800 disabled:opacity-60"
                  >
                    {{ t('problems.comments.save_button') }}
                  </button>
                  <button
                    type="button"
                    class="rounded-md border border-gray-300 px-3 py-1 text-xs text-gray-700 hover:border-gray-500"
                    @click="editingId = null"
                  >
                    {{ t('problems.comments.cancel_button') }}
                  </button>
                </div>
              </form>
            </template>
            <template v-else>
              <p class="whitespace-pre-line">{{ reply.body }}</p>
              <p class="mt-1 text-xs text-gray-500">
                {{ t('problems.comments.by', { name: reply.user.name }) }} &middot; {{ formatDate(reply.created_at) }}
              </p>
              <div v-if="isOwnComment(reply)" class="mt-1 flex gap-3 text-xs">
                <button type="button" class="text-gray-600 hover:text-secondary" @click="startEdit(reply)">
                  {{ t('problems.comments.edit_button') }}
                </button>
                <button type="button" class="text-red-600 hover:text-red-800" @click="remove(reply.id)">
                  {{ t('problems.comments.delete_button') }}
                </button>
              </div>
            </template>
          </li>
        </ul>

        <form v-if="replyingToId === comment.id" class="mt-3 ml-4 flex flex-col gap-2" @submit.prevent="submitReply(comment.id)">
          <textarea
            v-model="replyBody"
            rows="2"
            maxlength="2000"
            :placeholder="t('problems.comments.reply_placeholder')"
            class="border border-gray-300 rounded-md px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
          />
          <p v-if="problemsStore.errors.postComment.parent_id" class="text-red-600 text-xs" role="alert">
            {{ problemsStore.errors.postComment.parent_id[0] }}
          </p>
          <div class="flex gap-2">
            <button
              type="submit"
              :disabled="problemsStore.loading.postComment || !replyBody"
              class="self-start rounded-md bg-gray-900 px-3 py-1 text-xs text-white hover:bg-gray-800 disabled:opacity-60"
            >
              {{ t('problems.comments.reply_submit') }}
            </button>
            <button
              type="button"
              class="rounded-md border border-gray-300 px-3 py-1 text-xs text-gray-700 hover:border-gray-500"
              @click="replyingToId = null"
            >
              {{ t('problems.comments.cancel_button') }}
            </button>
          </div>
        </form>
      </li>
    </ul>

    <form v-if="authStore.isAuthenticated" class="flex flex-col gap-2 max-w-sm" @submit.prevent="submitTopLevel">
      <textarea
        v-model="newCommentBody"
        rows="3"
        maxlength="2000"
        :placeholder="t('problems.comments.placeholder')"
        class="border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-secondary"
      />
      <p v-if="problemsStore.errors.postComment.body" class="text-red-600 text-sm" role="alert">
        {{ problemsStore.errors.postComment.body[0] }}
      </p>
      <button
        type="submit"
        :disabled="problemsStore.loading.postComment || !newCommentBody"
        class="self-start rounded-md bg-gray-900 px-4 py-1.5 text-sm text-white hover:bg-gray-800 disabled:opacity-60"
      >
        {{ problemsStore.loading.postComment ? t('problems.comments.submitting') : t('problems.comments.submit_button') }}
      </button>
    </form>

    <div v-else>
      <button type="button" class="text-sm text-gray-600 hover:text-secondary" @click="requireAuth">
        {{ t('problems.comments.add_toggle') }}
      </button>
      <p v-if="authRequired" class="mt-2 text-sm text-red-600" role="alert">
        {{ t('problems.comments.login_required') }}
        <NuxtLink :to="$localePath(loginLink)" class="underline">{{ t('auth.login_link') }}</NuxtLink>
      </p>
    </div>
  </section>
</template>
