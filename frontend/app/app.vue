<script setup>
/**
 * An enter-only fade+slide page transition, done with a real GSAP tween
 * (`css: false`) like every other animation here (see plugins/gsap.js).
 *
 * Deliberately no leave animation and no `mode: "out-in"`: with async
 * pages (top-level await → <Suspense>), a click that lands while an
 * out-in leave is still running gets its navigation silently dropped —
 * the URL changes but the new page never mounts, and every later
 * navigation in that tab stays blank until a reload. It reproduced on
 * roughly a third of quick clicks (always right after the login redirect
 * to home), showing up as "the Problems/Solutions list is empty". With an
 * instant leave the old page is gone before the new one enters, so there
 * is still no layout jump.
 */
const { $gsap } = useNuxtApp()

// Site-wide SEO defaults + tracking snippets — see composables/useSiteHead.js.
useSiteHead()

function onEnter(el, done) {
  if (!$gsap) return done()
  $gsap.fromTo(el, { opacity: 0, y: 16 }, { opacity: 1, y: 0, duration: 0.45, ease: 'power2.out', onComplete: done })
}

</script>

<template>
  <div>
    <NuxtRouteAnnouncer />
    <NuxtLayout>
      <NuxtPage :transition="{ name: 'page', css: false, onEnter }" />
    </NuxtLayout>
  </div>
</template>
