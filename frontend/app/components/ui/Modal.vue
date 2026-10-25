<script setup>
/**
 * A minimal, reusable modal shell — overlay + centered panel, Escape and
 * backdrop-click both close it, body scroll is locked while open. Content
 * is the default slot; callers own their own form/fields and just emit
 * `close` (or let the overlay/Escape do it) when done.
 */
const props = defineProps({
  open: { type: Boolean, required: true },
  title: { type: String, default: '' },
  // 'md' (default) keeps the original max-w-lg; 'xl' is for wide content
  // such as the share-card studio's preview + controls.
  size: { type: String, default: 'md' },
})

const emit = defineEmits(['close'])
const { t } = useI18n()

function onKeydown(event) {
  if (event.key === 'Escape') emit('close')
}

// A `@keydown` on the overlay div only fires while that div itself has
// focus — it never catches Escape pressed while a form field inside has
// focus, which is the whole point of an Escape-to-close affordance. A
// window-level listener, added only while open, is what actually works.
watch(
  () => props.open,
  (isOpen) => {
    if (import.meta.server) return
    document.body.style.overflow = isOpen ? 'hidden' : ''
    if (isOpen) {
      window.addEventListener('keydown', onKeydown)
    } else {
      window.removeEventListener('keydown', onKeydown)
    }
  },
)

onBeforeUnmount(() => {
  if (import.meta.server) return
  document.body.style.overflow = ''
  window.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <Teleport to="body">
    <div v-if="open" class="fixed inset-0 z-[100] flex items-start justify-center overflow-y-auto bg-secondary/40 px-4 py-10" @click.self="emit('close')">
      <div class="w-full rounded-2xl bg-white p-6 shadow-[0_28px_60px_-20px_rgba(19,78,108,0.35)]" :class="size === 'xl' ? 'max-w-4xl' : 'max-w-lg'" role="dialog" aria-modal="true">
        <div class="mb-4 flex items-center justify-between gap-4">
          <h2 v-if="title" class="text-lg font-bold text-secondary">{{ title }}</h2>
          <button
            type="button"
            class="ml-auto flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-100 hover:text-secondary focus:outline-none focus:ring-2 focus:ring-secondary"
            :aria-label="t('actions.close')"
            @click="emit('close')"
          >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
          </button>
        </div>
        <slot />
      </div>
    </div>
  </Teleport>
</template>
