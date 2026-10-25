/**
 * The one place the app talks to GA4 (gtag), Google Tag Manager
 * (dataLayer) and Meta Pixel (fbq) — see docs/SEO_AND_TRACKING_DESIGN.md.
 * Each call is a silent no-op for any tool that isn't configured (or on
 * the server), so callers never need to check.
 */

// Our event name -> Meta's standard event, where one genuinely fits. Every
// other event is sent to the Pixel as a custom event under its own name.
const PIXEL_STANDARD_EVENTS = {
  sign_up: 'CompleteRegistration',
  search: 'Search',
}

export function useTracking() {
  const siteSettings = useSiteSettingsStore()

  /**
   * Sent by plugins/tracking.client.js after every page render, including
   * the first — GA4's own automatic page_view is turned off in its config
   * snippet and the Pixel's history-based one via fbq.disablePushState, so
   * this is the only source and nothing is counted twice.
   */
  function trackPageView() {
    if (import.meta.server) return

    const page = {
      page_location: window.location.href,
      page_path: window.location.pathname + window.location.search,
      page_title: document.title,
    }

    if (siteSettings.ga4Id && window.gtag) window.gtag('event', 'page_view', page)
    if (siteSettings.gtmId && window.dataLayer) window.dataLayer.push({ event: 'virtual_page_view', ...page })
    if (siteSettings.pixelId && window.fbq) window.fbq('track', 'PageView')
  }

  /**
   * A conversion/product event. Keep `params` free of personal data (no
   * emails, names, phone numbers, free text) — it leaves for Google/Meta.
   */
  function trackEvent(name, params = {}) {
    if (import.meta.server) return

    if (siteSettings.ga4Id && window.gtag) window.gtag('event', name, params)
    if (siteSettings.gtmId && window.dataLayer) window.dataLayer.push({ event: name, ...params })
    if (siteSettings.pixelId && window.fbq) {
      if (PIXEL_STANDARD_EVENTS[name]) window.fbq('track', PIXEL_STANDARD_EVENTS[name], params)
      else window.fbq('trackCustom', name, params)
    }
  }

  return { trackPageView, trackEvent }
}
