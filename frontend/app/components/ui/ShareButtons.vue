<script setup>
/**
 * Reusable share row — see docs/SOCIAL_CARDS_DESIGN.md. Platform share
 * URLs only (Facebook/LinkedIn/X/WhatsApp — no Messenger button: it
 * requires a configured Facebook App ID for the Dialog API, which this
 * project doesn't have; native Web Share API already covers Messenger on
 * mobile where the OS offers it) + Copy Link + the native Web Share API
 * where the browser supports it. No social login anywhere — every one of
 * these is a plain URL open or a clipboard write.
 */
const props = defineProps({
  url: { type: String, required: true },
  title: { type: String, required: true },
  cardType: { type: String, required: true },
  entityType: { type: String, default: null },
  entityId: { type: [String, Number], default: null },
  // Backend social-card image URL — when given, a "Download Image"
  // button is also shown (Step 8 only applies where generation exists).
  imageUrl: { type: String, default: null },
})

const { t } = useI18n()
const copied = ref(false)
const canNativeShare = computed(() => import.meta.client && typeof navigator !== 'undefined' && !!navigator.share)

function track(event, platform = null) {
  if (import.meta.server) return
  const { request } = useApi()
  // Fire-and-forget — a share/download action must never be blocked or
  // delayed by analytics recording (same isolation rule the backend's
  // own AnalyticsService::record() already enforces for every other
  // event in this project).
  request({
    url: '/social-cards/track',
    method: 'POST',
    data: {
      event,
      card_type: props.cardType,
      entity_type: props.entityType,
      entity_id: props.entityId,
      platform,
    },
  })
}

const PLATFORM_URLS = {
  facebook: (url) => `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`,
  linkedin: (url) => `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(url)}`,
  x: (url, title) => `https://twitter.com/intent/tweet?url=${encodeURIComponent(url)}&text=${encodeURIComponent(title)}`,
  whatsapp: (url, title) => `https://wa.me/?text=${encodeURIComponent(`${title} ${url}`)}`,
}

function shareTo(platform) {
  track('share_clicked', platform)
  const link = PLATFORM_URLS[platform](props.url, props.title)
  window.open(link, '_blank', 'noopener,noreferrer,width=600,height=520')
}

async function copyLink() {
  track('share_clicked', 'copy_link')
  try {
    await navigator.clipboard.writeText(props.url)
    copied.value = true
    setTimeout(() => {
      copied.value = false
    }, 2000)
  } catch {
    // Clipboard API unavailable/denied — nothing useful to recover into,
    // same silent-no-op convention this app already uses for optional
    // browser-capability-gated features (see localStorage guards).
  }
}

async function nativeShare() {
  track('share_clicked', 'native')
  try {
    await navigator.share({ title: props.title, url: props.url })
  } catch {
    // User cancelled the native share sheet, or the call failed — no
    // error state to show, same as a cancelled OS file picker.
  }
}

function downloadImage() {
  if (!props.imageUrl) return
  track('card_downloaded')
  window.open(`${props.imageUrl}?download=1`, '_blank')
}
</script>

<template>
  <div class="flex flex-wrap items-center gap-2">
    <span class="text-xs font-semibold tracking-wide text-secondary/50 uppercase">{{ t('share.label') }}</span>

    <button
      type="button"
      class="rounded-full border border-[#E7E6F0] bg-white px-3 py-1.5 text-xs font-semibold text-secondary hover:border-secondary/40"
      @click="shareTo('facebook')"
    >
      Facebook
    </button>
    <button
      type="button"
      class="rounded-full border border-[#E7E6F0] bg-white px-3 py-1.5 text-xs font-semibold text-secondary hover:border-secondary/40"
      @click="shareTo('linkedin')"
    >
      LinkedIn
    </button>
    <button
      type="button"
      class="rounded-full border border-[#E7E6F0] bg-white px-3 py-1.5 text-xs font-semibold text-secondary hover:border-secondary/40"
      @click="shareTo('x')"
    >
      X
    </button>
    <button
      type="button"
      class="rounded-full border border-[#E7E6F0] bg-white px-3 py-1.5 text-xs font-semibold text-secondary hover:border-secondary/40"
      @click="shareTo('whatsapp')"
    >
      WhatsApp
    </button>
    <button
      type="button"
      class="rounded-full border border-[#E7E6F0] bg-white px-3 py-1.5 text-xs font-semibold text-secondary hover:border-secondary/40"
      @click="copyLink"
    >
      {{ copied ? t('share.copied') : t('share.copy_link') }}
    </button>
    <button
      v-if="canNativeShare"
      type="button"
      class="rounded-full border border-[#E7E6F0] bg-white px-3 py-1.5 text-xs font-semibold text-secondary hover:border-secondary/40"
      @click="nativeShare"
    >
      {{ t('share.more') }}
    </button>
    <button
      v-if="imageUrl"
      type="button"
      class="rounded-full bg-secondary/10 px-3 py-1.5 text-xs font-semibold text-secondary hover:bg-secondary/15"
      @click="downloadImage"
    >
      {{ t('share.download_image') }}
    </button>
  </div>
</template>
