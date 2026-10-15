<script setup>
/**
 * A simple fade+slide cross-page transition, done with real GSAP tweens
 * (`css: false`) rather than a CSS transition class — matches how every
 * other animation in this app is driven (see plugins/gsap.client.js).
 * `mode: "out-in"` waits for the leave to finish before the next page
 * enters, avoiding a layout jump where both pages are briefly mounted at
 * once.
 */
const { $gsap } = useNuxtApp()

function onEnter(el, done) {
  if (!$gsap) return done()
  $gsap.fromTo(el, { opacity: 0, y: 16 }, { opacity: 1, y: 0, duration: 0.45, ease: 'power2.out', onComplete: done })
}

function onLeave(el, done) {
  if (!$gsap) return done()
  $gsap.to(el, { opacity: 0, y: -16, duration: 0.3, ease: 'power1.in', onComplete: done })
}
</script>

<template>
  <div>
    <NuxtRouteAnnouncer />
    <NuxtLayout>
      <NuxtPage :transition="{ name: 'page', mode: 'out-in', css: false, onEnter, onLeave }" />
    </NuxtLayout>
  </div>
</template>
