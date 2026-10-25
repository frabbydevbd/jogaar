/**
 * "Made by Que" credit — a self-contained widget (assets/js/made-by-que.min.js:
 * no network calls, no cookies/storage, renders inside Shadow DOM so the
 * site's CSS can't touch it and vice versa).
 *
 * Shown as a floating badge on the right edge (its drawer opens from the
 * right too). Loaded only after the app has mounted, as its own lazy chunk
 * that never blocks the page; the badge lives on <body>, outside the Vue
 * app, so it survives SPA navigations, and the script guards against
 * running twice.
 *
 * Language needs no wiring here: the widget follows <html lang> by itself
 * (its default `lang: 'auto'`), and useSiteHead() keeps that attribute in
 * sync with the site locale — so switching language re-translates the
 * badge and drawer live.
 */

// The script pins its floating badge 16px above the bottom-right corner.
// From `xl` up — where the layout's fixed language tab is shown,
// vertically centred on the right edge — it's lifted to sit below that tab
// instead. Injected into the widget's own (open) shadow root, the only
// place its styles can be reached, rather than editing the vendor file.
const FLOATING_POSITION_CSS = `
@media (min-width: 1280px) {
  .floating.right { bottom: 24px; right: 18px; }
}
`

// This site's answer to the drawer's "How was this site built?" chip.
// Site-specific, so it lives here rather than in the portable widget file.
const BUILT = {
  intro: {
    en: '{name} built this whole site with Claude, Anthropic\'s AI. Claude designed every screen and wrote every line of code while {name} directed. Not a single line was written by hand. Here\'s what\'s under the hood:',
    bn: '{name} এই পুরো সাইটটা বানিয়েছে Anthropic-এর AI, Claude দিয়ে। প্রতিটা স্ক্রিনের ডিজাইন আর প্রতিটা লাইন কোড Claude-এর করা, {name} শুধু দিকনির্দেশনা দিয়েছে। হাতে একটা লাইন কোডও লেখা হয়নি। ভেতরে যা আছে:',
  },
  tech: [
    {
      name: 'Claude (Anthropic)',
      what: {
        en: 'Designed and developed everything: UI, backend, frontend, tests and docs.',
        bn: 'সবকিছুর ডিজাইন ও ডেভেলপমেন্ট: UI, ব্যাকএন্ড, ফ্রন্টএন্ড, টেস্ট আর ডকুমেন্টেশন।',
      },
    },
    {
      name: 'Laravel 13 + MySQL',
      what: {
        en: 'The backend: one versioned REST API with secure cookie-based login (Sanctum).',
        bn: 'ব্যাকএন্ড: একটা ভার্সনড REST API, নিরাপদ কুকি-ভিত্তিক লগইনসহ (Sanctum)।',
      },
    },
    {
      name: 'Nuxt 4 + Vue 3',
      what: {
        en: 'This public site, server-rendered for speed and search engines, in Bangla and English.',
        bn: 'এই পাবলিক সাইট: দ্রুত লোড আর সার্চ ইঞ্জিনের জন্য সার্ভার-রেন্ডারড, বাংলা ও ইংরেজিতে।',
      },
    },
    {
      name: 'Tailwind CSS 4',
      what: {
        en: 'Styling and the responsive layout.',
        bn: 'স্টাইলিং আর রেসপন্সিভ লেআউট।',
      },
    },
    {
      name: 'GSAP',
      what: {
        en: 'Page transitions and scroll animations.',
        bn: 'পেজ ট্রানজিশন আর স্ক্রল অ্যানিমেশন।',
      },
    },
  ],
}

// This site's answer to the drawer's "Why this site?" chip — what Jogaar
// is for and who gets something out of it.
const WHY = {
  intro: {
    en: 'Most products start with a guess. Jogaar starts with real problems people in Bangladesh actually face, and lets the community show which ones matter before anyone builds anything. Here\'s who it helps:',
    bn: 'বেশিরভাগ প্রোডাক্ট শুরু হয় অনুমান দিয়ে। জোগাড় শুরু হয় বাংলাদেশের মানুষের আসল সমস্যা দিয়ে, আর কেউ কিছু বানানোর আগেই কমিউনিটি দেখিয়ে দেয় কোন সমস্যাগুলো সত্যিই জরুরি। যাদের কাজে লাগে:',
  },
  items: [
    {
      name: { en: 'Anyone with a problem', bn: 'যার একটা সমস্যা আছে' },
      what: {
        en: 'Post an everyday problem in Bangla or English. If others face it too, it gets noticed, and someone may build the fix.',
        bn: 'বাংলা বা ইংরেজিতে প্রতিদিনের একটা সমস্যা লিখুন। অন্যরাও একই সমস্যায় পড়লে সেটা নজরে আসে, আর কেউ হয়তো সমাধানটা বানিয়ে ফেলে।',
      },
    },
    {
      name: { en: 'Builders & developers', bn: 'বিল্ডার ও ডেভেলপার' },
      what: {
        en: 'Skip the guesswork. See which problems people have, need solved and would even pay for, then build for demand that\'s already there.',
        bn: 'অনুমান বাদ দিন। কোন সমস্যায় মানুষ ভুগছে, সমাধান চায়, এমনকি টাকা দিতেও রাজি, সেটা দেখে নিয়ে আগে থেকেই থাকা চাহিদার জন্য বানান।',
      },
    },
    {
      name: { en: 'Entrepreneurs & startups', bn: 'উদ্যোক্তা ও স্টার্টআপ' },
      what: {
        en: 'Find an idea backed by real demand before you spend a taka on it.',
        bn: 'এক টাকা খরচের আগেই আসল চাহিদার প্রমাণসহ একটা আইডিয়া খুঁজে নিন।',
      },
    },
    {
      name: { en: 'The community', bn: 'কমিউনিটি' },
      what: {
        en: 'Tap "I have this problem too" on the ones you share, and help the problems that matter most rise to the top.',
        bn: 'যে সমস্যা আপনারও আছে তাতে "আমারও এই সমস্যা আছে" চাপুন, আর সবচেয়ে জরুরি সমস্যাগুলো সামনে আনতে সাহায্য করুন।',
      },
    },
  ],
}

export default defineNuxtPlugin((nuxtApp) => {
  nuxtApp.hook('app:mounted', async () => {
    window.MadeByQue = {
      floating: true,
      position: 'right',
      why: WHY,
      built: BUILT,
    }

    await import('~/assets/js/made-by-que.min.js')

    const shadow = document.querySelector('[data-made-by-que-host]')?.shadowRoot
    if (shadow) {
      const style = document.createElement('style')
      style.textContent = FLOATING_POSITION_CSS
      shadow.appendChild(style)
    }
  })
})
