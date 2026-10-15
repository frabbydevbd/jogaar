/**
 * Site-wide GSAP setup. A UNIVERSAL plugin (no `.client` suffix) on
 * purpose: `v-reveal`/`v-reveal-stagger` appear in templates that render
 * on the server too, and Vue's SSR compiler calls `ssrGetDirectiveProps`
 * for every directive it finds — if the directive was never registered
 * (which a `.client.js`-only plugin guarantees, since it simply never
 * runs during SSR), that call crashes with "Cannot read properties of
 * undefined (reading 'getSSRProps')" and every page 500s. A real bug
 * found via a direct server request, not just a missed-animation report.
 *
 * The directives themselves are still client-only in effect — their
 * `mounted` hook never fires during SSR regardless of registration, so
 * server-side this file just registers harmless no-ops; all the GSAP/
 * ScrollTrigger work happens only once `import.meta.client` is true.
 *
 * Provides two directives any template can use directly, no per-page
 * imports needed:
 *
 * - `v-reveal` — fades + slides a single element up as it enters the
 *   viewport. Runs once (`once: true`) — this is an entrance animation,
 *   not a "re-animate every time you scroll past it" effect, which reads
 *   as noisy on a content site like this one.
 * - `v-reveal-stagger` — same effect, applied to a container's direct
 *   children with a staggered delay (card grids, FAQ lists, problem
 *   rows) — so a grid reveals left-to-right/top-to-bottom instead of
 *   every card popping in simultaneously.
 *
 * Respects `prefers-reduced-motion`: both directives skip straight to
 * the final visible state with no animation when the user has that set.
 */
export default defineNuxtPlugin(async (nuxtApp) => {
  if (import.meta.server) {
    nuxtApp.vueApp.directive('reveal', {})
    nuxtApp.vueApp.directive('reveal-stagger', {})
    return
  }

  const { gsap } = await import('gsap')
  const { ScrollTrigger } = await import('gsap/ScrollTrigger')
  gsap.registerPlugin(ScrollTrigger)

  const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches

  function revealSingle(el, options = {}) {
    const { y = 24, duration = 0.7, delay = 0 } = options

    if (prefersReducedMotion()) {
      gsap.set(el, { opacity: 1, y: 0 })
      return
    }

    gsap.set(el, { opacity: 0, y })
    gsap.to(el, {
      opacity: 1,
      y: 0,
      duration,
      delay,
      ease: 'power2.out',
      scrollTrigger: {
        trigger: el,
        start: 'top 88%',
        once: true,
      },
    })
  }

  function revealStagger(el, options = {}) {
    const { y = 24, duration = 0.6, stagger = 0.12 } = options
    const children = Array.from(el.children)

    if (!children.length) return

    if (prefersReducedMotion()) {
      gsap.set(children, { opacity: 1, y: 0 })
      return
    }

    gsap.set(children, { opacity: 0, y })
    gsap.to(children, {
      opacity: 1,
      y: 0,
      duration,
      stagger,
      ease: 'power2.out',
      scrollTrigger: {
        trigger: el,
        start: 'top 88%',
        once: true,
      },
    })
  }

  nuxtApp.vueApp.directive('reveal', {
    mounted(el, binding) {
      revealSingle(el, binding.value || {})
    },
  })

  nuxtApp.vueApp.directive('reveal-stagger', {
    mounted(el, binding) {
      revealStagger(el, binding.value || {})
    },
  })

  return {
    provide: { gsap, ScrollTrigger },
  }
})
