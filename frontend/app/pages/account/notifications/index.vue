<script setup>
// See middleware/auth.js — plugins/auth.js already resolved the current
// user before this page rendered. Same client-only onMounted-fetch
// pattern as pages/account/solutions/index.vue (an authenticated-only
// page has no SEO reason to be SSR-awaited).
definePageMeta({ middleware: ['auth'] })

import Pagination from '~/components/ui/Pagination.vue'
import EmptyState from '~/components/ui/EmptyState.vue'

const { t, locale } = useI18n()
const router = useRouter()
const localePath = useLocalePath()
const notificationsStore = useNotificationsStore()

const loading = ref(true)
const page = ref(1)

onMounted(async () => {
  await notificationsStore.fetchNotifications({ page: page.value })
  loading.value = false
})

function goToPage(nextPage) {
  page.value = nextPage
  notificationsStore.fetchNotifications({ page: page.value })
}

function displayTitle(notification) {
  const subject = notification.problem || notification.solution
  if (!subject) return t('notifications.untitled_fallback')
  const title = locale.value === 'bn' ? subject.title_bn || subject.title : subject.title
  return title || t('notifications.untitled_fallback')
}

function message(notification) {
  return t(`notifications.messages.${notification.type}.${notification.status}`, { title: displayTitle(notification) })
}

function formatDate(value) {
  return new Date(value).toLocaleDateString(locale.value === 'bn' ? 'bn-BD' : 'en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  })
}

async function open(notification) {
  if (!notification.read_at) await notificationsStore.markAsRead(notification.id)
  if (notification.link) router.push(localePath(notification.link))
}

async function markAllRead() {
  await notificationsStore.markAllAsRead()
}

useSeoMeta({ title: t('notifications.page_title') })
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-8 pt-16 pb-8">
    <div class="mb-6 flex items-center justify-between">
      <h1 class="text-2xl font-semibold">{{ t('notifications.page_title') }}</h1>
      <button
        v-if="notificationsStore.list.some((n) => !n.read_at)"
        type="button"
        :disabled="notificationsStore.loading.markAllRead"
        class="text-sm font-medium text-secondary hover:underline disabled:opacity-60"
        @click="markAllRead"
      >
        {{ t('notifications.mark_all_read') }}
      </button>
    </div>

    <p v-if="loading">…</p>
    <p v-else-if="notificationsStore.errors.list" class="text-red-600" role="alert">{{ notificationsStore.errors.list }}</p>
    <EmptyState v-else-if="!notificationsStore.list.length" :text="t('notifications.none_yet')" />

    <ul v-else class="flex flex-col gap-2">
      <li v-for="notification in notificationsStore.list" :key="notification.id">
        <button
          type="button"
          class="flex w-full items-start gap-3 rounded-lg border p-4 text-left transition hover:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary"
          :class="notification.read_at ? 'border-gray-200 bg-white' : 'border-secondary/30 bg-secondary/5'"
          @click="open(notification)"
        >
          <span
            class="mt-1.5 h-2 w-2 shrink-0 rounded-full"
            :class="notification.read_at ? 'bg-transparent' : 'bg-secondary'"
            aria-hidden="true"
          ></span>
          <span class="flex-1">
            <span class="block text-sm" :class="notification.read_at ? 'text-gray-700' : 'font-semibold text-gray-900'">
              {{ message(notification) }}
            </span>
            <span class="mt-1 block text-xs text-gray-500">{{ formatDate(notification.created_at) }}</span>
          </span>
        </button>
      </li>
    </ul>

    <Pagination v-if="notificationsStore.meta" :meta="notificationsStore.meta" @change="goToPage" />
  </div>
</template>
