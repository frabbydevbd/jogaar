/**
 * Site-wide <head>, called once from app.vue — see
 * docs/SEO_AND_TRACKING_DESIGN.md. Everything here is a default: a page's
 * own useSeoMeta()/useHead() (title, description, og:*, canonical) is
 * registered later and wins on the same tag.
 *
 * Covers: <html lang>, the title template, default description / share
 * image / canonical / og:url, search-engine verification tags, homepage
 * JSON-LD (Organization + WebSite with a sitelinks search box), and the
 * GTM / GA4 / Meta Pixel loader snippets — each only when its admin
 * setting is present.
 */

// JSON-LD lives inside a <script>; escaping "<" keeps an admin-entered
// value like "</script>" from ending the tag early.
function toJsonLd(data) {
  return JSON.stringify(data).replace(/</g, '\\u003c')
}

export function useSiteHead() {
  const { t, locale, locales } = useI18n()
  const route = useRoute()
  const switchLocalePath = useSwitchLocalePath()
  const localePath = useLocalePath()
  const config = useRuntimeConfig()
  const siteSettings = useSiteSettingsStore()

  const settings = computed(() => siteSettings.settings)
  const isBn = computed(() => locale.value === 'bn')
  const siteUrl = config.public.siteUrl.replace(/\/$/, '')

  const siteName = computed(() => (isBn.value ? settings.value.site_name_bn : settings.value.site_name) || t('nav.site_name'))
  const description = computed(() => (isBn.value ? settings.value.default_meta_description_bn : settings.value.default_meta_description) || t('home.hero_subtitle'))
  // Path only, no query string: a filtered/paginated list page that wants
  // its query in the canonical sets its own (see pages/problems/index.vue).
  const pageUrl = computed(() => `${siteUrl}${route.path === '/' ? '/' : route.path}`)
  const ogImage = computed(() => settings.value.default_og_image_url || undefined)

  // BCP-47 tag per locale code (nuxt.config.js i18n.locales[].language).
  const languageTag = (code) => locales.value.find((l) => l.code === code)?.language || code

  // Both brand spellings — a page title that already contains either one
  // (the homepage's, or a CMS title like "How It Works — Jogaar
  // Bangladesh") must not get the site name appended a second time.
  const brandNames = computed(() =>
    [settings.value.site_name, settings.value.site_name_bn, t('nav.site_name'), 'Jogaar Bangladesh', 'জোগাড় বাংলাদেশ'].filter(Boolean),
  )

  // One URL per language (strategy: prefix_except_default) — tell search
  // engines about each version; x-default is the Bangla one.
  const alternateLinks = computed(() => {
    const links = locales.value.map((l) => ({
      key: `hreflang-${l.code}`,
      rel: 'alternate',
      hreflang: l.language || l.code,
      href: `${siteUrl}${(switchLocalePath(l.code) || '/').split('?')[0]}`,
    }))
    links.push({ key: 'hreflang-x-default', rel: 'alternate', hreflang: 'x-default', href: `${siteUrl}${(switchLocalePath('bn') || '/').split('?')[0]}` })
    return links
  })

  useHead({
    htmlAttrs: { lang: () => languageTag(locale.value) },
    // Titles that already carry the site name (the homepage's) are left alone.
    titleTemplate: (title) => {
      if (!title) return siteName.value
      return brandNames.value.some((name) => title.includes(name)) ? title : `${title} | ${siteName.value}`
    },
    link: () => [{ key: 'canonical', rel: 'canonical', href: pageUrl.value }, ...alternateLinks.value],
    meta: () => [
      settings.value.google_site_verification && { name: 'google-site-verification', content: settings.value.google_site_verification },
      settings.value.bing_site_verification && { name: 'msvalidate.01', content: settings.value.bing_site_verification },
      settings.value.facebook_domain_verification && { name: 'facebook-domain-verification', content: settings.value.facebook_domain_verification },
    ].filter(Boolean),
  })

  // og:title/og:description are deliberately not defaulted: Facebook/X
  // fall back to the page's own <title>/description, which is more
  // accurate than a site-wide default would be.
  useSeoMeta({
    description: () => description.value,
    ogSiteName: () => siteName.value,
    ogType: 'website',
    ogLocale: () => (isBn.value ? 'bn_BD' : 'en_US'),
    ogLocaleAlternate: () => (isBn.value ? 'en_US' : 'bn_BD'),
    ogUrl: () => pageUrl.value,
    ogImage: () => ogImage.value,
    twitterCard: () => (ogImage.value ? 'summary_large_image' : 'summary'),
    twitterSite: () => settings.value.twitter_handle || undefined,
  })

  // Google reads Organization/WebSite structured data from the homepage.
  const jsonLd = computed(() => {
    // The homepage in either language (/ or /en).
    if (route.path !== localePath('/')) return null

    const organization = {
      '@type': 'Organization',
      '@id': `${siteUrl}/#organization`,
      name: siteName.value,
      url: `${siteUrl}/`,
    }
    if (settings.value.social_profile_urls?.length) organization.sameAs = settings.value.social_profile_urls

    return {
      '@context': 'https://schema.org',
      '@graph': [
        organization,
        {
          '@type': 'WebSite',
          '@id': `${siteUrl}/#website`,
          name: siteName.value,
          url: `${siteUrl}/`,
          inLanguage: ['bn-BD', 'en'],
          publisher: { '@id': `${siteUrl}/#organization` },
          potentialAction: {
            '@type': 'SearchAction',
            target: { '@type': 'EntryPoint', urlTemplate: `${siteUrl}/search?q={search_term_string}` },
            'query-input': 'required name=search_term_string',
          },
        },
      ],
    }
  })

  // The three loader snippets are each vendor's own recommended snippet.
  // IDs come from the store's format-checked getters, never the raw
  // setting, because they're interpolated into inline script.
  //   - GA4: send_page_view:false — plugins/tracking.client.js sends every
  //     page view itself (initial load included), so SPA navigations are
  //     counted with the right title.
  //   - Pixel: fbq.disablePushState stops the Pixel's own history-change
  //     PageView, for the same reason.
  useHead({
    script: () => {
      const scripts = []

      if (jsonLd.value) {
        scripts.push({ key: 'site-jsonld', type: 'application/ld+json', innerHTML: toJsonLd(jsonLd.value) })
      }

      if (siteSettings.gtmId) {
        scripts.push({
          key: 'gtm',
          innerHTML: `(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','${siteSettings.gtmId}');`,
        })
      }

      if (siteSettings.ga4Id) {
        scripts.push(
          { key: 'ga4-loader', src: `https://www.googletagmanager.com/gtag/js?id=${siteSettings.ga4Id}`, async: true },
          {
            key: 'ga4-config',
            innerHTML: `window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','${siteSettings.ga4Id}',{send_page_view:false});`,
          },
        )
      }

      if (siteSettings.pixelId) {
        scripts.push({
          key: 'meta-pixel',
          innerHTML: `!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq.disablePushState=true;fbq('init','${siteSettings.pixelId}');`,
        })
      }

      return scripts
    },
    noscript: () => {
      const noscripts = []

      if (siteSettings.gtmId) {
        noscripts.push({
          key: 'gtm-noscript',
          tagPosition: 'bodyOpen',
          innerHTML: `<iframe src="https://www.googletagmanager.com/ns.html?id=${siteSettings.gtmId}" height="0" width="0" style="display:none;visibility:hidden"></iframe>`,
        })
      }

      if (siteSettings.pixelId) {
        noscripts.push({
          key: 'meta-pixel-noscript',
          innerHTML: `<img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id=${siteSettings.pixelId}&ev=PageView&noscript=1">`,
        })
      }

      return noscripts
    },
  })
}
