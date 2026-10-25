<script setup>
/**
 * "Download Image" studio: a live preview of the share card plus theme,
 * photo and name controls; every change redraws the canvas immediately,
 * and Download/Share export exactly what the preview shows. Drawing lives
 * in utils/shareCard.js. Everything happens in the browser — the photo is
 * read from a local file and never uploaded.
 *
 * Fonts (incl. Noto Sans Bengali) come from the site-wide Google Fonts
 * stylesheet in nuxt.config.js; loadShareCardFonts() just waits for them.
 *
 * Theme + name are remembered per device (localStorage, try/catch'd — a
 * convenience only); the photo is deliberately not stored.
 */
import Modal from '~/components/ui/Modal.vue'
import { drawShareCard, loadShareCardFonts, SHARE_CARD_THEMES } from '~/utils/shareCard'

const props = defineProps({
  open: { type: Boolean, required: true },
  card: { type: Object, required: true },
  fileName: { type: String, default: 'jogaar-card' },
})

const emit = defineEmits(['close', 'downloaded'])

const { t } = useI18n()

const PREFS_KEY = 'jb.share-card-prefs'
const NAME_MAX = 40

const themeKeys = Object.keys(SHARE_CARD_THEMES)
const theme = ref('jogaar')
const name = ref('')
const photo = ref(null) // HTMLImageElement
const photoUrl = ref('')
const canvasEl = ref(null)
const photoInput = ref(null)
const fontsReady = ref(false)
const busy = ref(false)
const canShareFiles = ref(false)

function readPrefs() {
  try {
    const saved = JSON.parse(localStorage.getItem(PREFS_KEY) || 'null')
    if (saved && SHARE_CARD_THEMES[saved.theme]) theme.value = saved.theme
    if (saved && typeof saved.name === 'string') name.value = saved.name.slice(0, NAME_MAX)
  } catch {
    // ignore — defaults are fine
  }
}

function writePrefs() {
  try {
    localStorage.setItem(PREFS_KEY, JSON.stringify({ theme: theme.value, name: name.value }))
  } catch {
    // ignore
  }
}

let frame = 0
function redraw() {
  if (!canvasEl.value) return
  cancelAnimationFrame(frame)
  frame = requestAnimationFrame(() => {
    drawShareCard(canvasEl.value, props.card, {
      theme: theme.value,
      name: name.value.trim(),
      photo: photo.value,
      labels: { sharedBy: t('share.studio.shared_by') },
    })
  })
}

watch(
  () => props.open,
  async (isOpen) => {
    if (!isOpen || import.meta.server) return
    readPrefs()
    await nextTick()
    redraw() // draw immediately with whatever fonts are ready…
    await loadShareCardFonts()
    fontsReady.value = true
    redraw() // …and again once the real fonts have loaded.
    try {
      const probe = new File([new Blob()], 'probe.png', { type: 'image/png' })
      canShareFiles.value = !!navigator.canShare?.({ files: [probe] })
    } catch {
      canShareFiles.value = false
    }
  },
  { immediate: true },
)

watch([theme, name, photo, () => props.card], () => {
  redraw()
  writePrefs()
}, { deep: true })

function pickPhoto() {
  photoInput.value?.click()
}

function onPhotoChange(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file || !file.type.startsWith('image/')) return
  const url = URL.createObjectURL(file)
  const img = new Image()
  img.onload = () => {
    if (photoUrl.value) URL.revokeObjectURL(photoUrl.value)
    photoUrl.value = url
    photo.value = img
  }
  img.src = url
}

function removePhoto() {
  if (photoUrl.value) URL.revokeObjectURL(photoUrl.value)
  photoUrl.value = ''
  photo.value = null
}

onBeforeUnmount(() => {
  cancelAnimationFrame(frame)
  if (photoUrl.value) URL.revokeObjectURL(photoUrl.value)
})

function toBlob() {
  // Draw synchronously so the export is exactly the current state.
  drawShareCard(canvasEl.value, props.card, {
    theme: theme.value,
    name: name.value.trim(),
    photo: photo.value,
    labels: { sharedBy: t('share.studio.shared_by') },
  })
  return new Promise((resolve) => canvasEl.value.toBlob(resolve, 'image/png'))
}

const exportName = computed(() => `${props.fileName}-${theme.value}.png`)

async function download() {
  busy.value = true
  try {
    const blob = await toBlob()
    if (!blob) return
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = exportName.value
    document.body.appendChild(a)
    a.click()
    a.remove()
    setTimeout(() => URL.revokeObjectURL(url), 4000)
    emit('downloaded', { theme: theme.value, withPhoto: !!photo.value, withName: !!name.value.trim() })
  } finally {
    busy.value = false
  }
}

async function shareImage() {
  busy.value = true
  try {
    const blob = await toBlob()
    if (!blob) return
    const file = new File([blob], exportName.value, { type: 'image/png' })
    await navigator.share({ files: [file], title: props.card.title })
    emit('downloaded', { theme: theme.value, withPhoto: !!photo.value, withName: !!name.value.trim(), shared: true })
  } catch {
    // Cancelled share sheet — nothing to report.
  } finally {
    busy.value = false
  }
}

function swatchStyle(key) {
  const th = SHARE_CARD_THEMES[key]
  return { background: `linear-gradient(135deg, ${th.bg[1]} 0 54%, ${th.accent} 54% 100%)` }
}
</script>

<template>
  <Modal :open="open" :title="t('share.studio.title')" size="xl" @close="emit('close')">
    <div class="grid gap-6 md:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] md:items-start">
      <!-- Live preview -->
      <div class="relative mx-auto w-full max-w-[440px]">
        <canvas
          ref="canvasEl"
          width="1080"
          height="1080"
          class="block aspect-square w-full rounded-2xl shadow-[0_24px_50px_-24px_rgba(19,78,108,0.45)] ring-1 ring-black/5"
          role="img"
          :aria-label="card.title"
        />
        <span v-if="!fontsReady" class="absolute top-3 right-3 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-semibold text-secondary">
          {{ t('share.studio.preparing') }}
        </span>
      </div>

      <!-- Controls -->
      <div class="flex flex-col gap-6">
        <div>
          <p class="mb-2.5 text-sm font-semibold text-secondary/70">{{ t('share.studio.theme') }}</p>
          <div class="flex flex-wrap gap-2.5" role="radiogroup" :aria-label="t('share.studio.theme')">
            <button
              v-for="key in themeKeys"
              :key="key"
              type="button"
              role="radio"
              :aria-checked="theme === key"
              :aria-label="t(`share.studio.themes.${key}`)"
              :title="t(`share.studio.themes.${key}`)"
              class="h-10 w-10 rounded-full ring-offset-2 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary"
              :class="theme === key ? 'ring-2 ring-secondary' : 'ring-1 ring-black/10 hover:scale-105'"
              :style="swatchStyle(key)"
              @click="theme = key"
            />
          </div>
        </div>

        <div class="flex flex-col gap-3">
          <input ref="photoInput" type="file" accept="image/*" class="hidden" @change="onPhotoChange" />
          <div class="flex flex-wrap items-center gap-3">
            <button
              type="button"
              class="inline-flex items-center gap-2.5 rounded-xl border border-dashed border-secondary/30 bg-white px-3 py-2 text-sm font-semibold text-secondary transition hover:border-secondary/60 hover:bg-secondary/5 focus:outline-none focus:ring-2 focus:ring-secondary"
              @click="pickPhoto"
            >
              <span class="flex h-8 w-8 items-center justify-center overflow-hidden rounded-lg bg-secondary/8">
                <img v-if="photoUrl" :src="photoUrl" alt="" class="h-full w-full object-cover" />
                <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="12" cy="7" r="4" /></svg>
              </span>
              {{ photoUrl ? t('share.studio.change_photo') : t('share.studio.add_photo') }}
            </button>
            <button v-if="photoUrl" type="button" class="text-sm font-semibold text-red-600 hover:underline" @click="removePhoto">
              {{ t('share.studio.remove_photo') }}
            </button>
          </div>
          <p class="text-xs text-secondary/55">{{ t('share.studio.photo_private') }}</p>

          <label class="sr-only" for="share-card-name">{{ t('share.studio.name_placeholder') }}</label>
          <input
            id="share-card-name"
            v-model="name"
            type="text"
            :maxlength="NAME_MAX"
            autocomplete="name"
            :placeholder="t('share.studio.name_placeholder')"
            class="w-full rounded-xl border border-[#E7E6F0] bg-[#FAFAFC] px-4 py-3 text-sm text-secondary placeholder:text-secondary/45 focus:border-secondary/40 focus:bg-white focus:outline-none focus:ring-2 focus:ring-secondary/20"
          />
        </div>

        <div class="flex flex-col gap-2.5 border-t border-[#EFEEF5] pt-5 sm:flex-row">
          <button
            type="button"
            :disabled="busy"
            class="inline-flex flex-1 items-center justify-center gap-2 rounded-full bg-secondary px-5 py-3 text-sm font-semibold text-white transition hover:bg-secondary/90 disabled:opacity-60 focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-2"
            @click="download"
          >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12" /><polyline points="7 10 12 15 17 10" /><path d="M5 21h14" /></svg>
            {{ t('share.download_image') }}
          </button>
          <button
            v-if="canShareFiles"
            type="button"
            :disabled="busy"
            class="inline-flex flex-1 items-center justify-center rounded-full border border-[#E7E6F0] bg-white px-5 py-3 text-sm font-semibold text-secondary transition hover:border-secondary/40 disabled:opacity-60"
            @click="shareImage"
          >
            {{ t('share.studio.share_image') }}
          </button>
        </div>
      </div>
    </div>
  </Modal>
</template>
