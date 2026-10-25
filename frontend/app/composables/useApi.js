/**
 * Universal API request function for the public frontend, built on top of
 * the Sanctum SPA cookie-auth flow documented in docs/PROJECT_ARCHITECTURE.md
 * §5.4/§7.5: fetch the CSRF cookie once, echo it back as X-XSRF-TOKEN on
 * mutating requests, always send credentials, and — the Nuxt-specific
 * wrinkle — forward the browser's Cookie header on SSR-time requests.
 *
 * This is the ONLY place in the app that talks to $fetch. Stores call
 * request({ url, method, params, data, formData, confirm, confirmMessage,
 * successMessage }) and get back a plain, never-thrown result:
 * { success, message, data, errors, meta, status, cancelled }.
 *
 * No auth state (token, user) is cached here — the guard is the session
 * cookie itself, resolved fresh by the API on every request.
 */
export function useApi() {
  const config = useRuntimeConfig()
  // Resolved here, synchronously, while the Nuxt context is guaranteed —
  // request() may run after an await. No context → no SSR hand-off.
  const nuxtApp = tryUseNuxtApp()
  const ssrResponses = nuxtApp ? useState('api-ssr-responses', () => ({})) : null

  function readCookie(name) {
    if (import.meta.server) return null
    const match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'))
    return match ? decodeURIComponent(match[1]) : null
  }

  async function ensureCsrfCookie() {
    if (import.meta.server || readCookie('XSRF-TOKEN')) return

    await $fetch('/sanctum/csrf-cookie', {
      baseURL: config.public.apiRoot,
      credentials: 'include',
    })
  }

  function buildQuery(params) {
    if (!params) return ''
    const search = new URLSearchParams()
    for (const [key, value] of Object.entries(params)) {
      if (value === null || value === undefined || value === '') continue
      search.set(key, value)
    }
    const query = search.toString()
    return query ? `?${query}` : ''
  }

  /**
   * Plain object -> FormData. Only what this project actually needs right
   * now: scalars, File/Blob values, and simple arrays (sent as repeated
   * `key[]` entries). Nested objects aren't supported — nothing here needs
   * them yet; extend only when a real case requires it.
   */
  function toFormData(data) {
    const formData = new FormData()
    for (const [key, value] of Object.entries(data ?? {})) {
      if (value === null || value === undefined) continue
      if (Array.isArray(value)) {
        value.forEach((item) => formData.append(`${key}[]`, item))
      } else {
        formData.append(key, value)
      }
    }
    return formData
  }

  async function rawRequest(path, options = {}) {
    const method = (options.method || 'GET').toUpperCase()
    const isMutating = !['GET', 'HEAD'].includes(method)
    const headers = { Accept: 'application/json', ...options.headers }

    if (import.meta.server) {
      Object.assign(headers, useRequestHeaders(['cookie']))
      // Sanctum's EnsureFrontendRequestsAreStateful only activates session
      // handling when the request carries an Origin/Referer matching a
      // configured stateful domain (see its own fromFrontend() check) — a
      // forwarded Cookie header alone is not sufficient. A real browser's
      // top-level navigation frequently sends neither header at all, so
      // this self-supplies the one Nuxt itself is already configured with
      // (matching SANCTUM_STATEFUL_DOMAINS) rather than relying on
      // whatever the original incoming request happened to include.
      // Without this, every SSR-rendered request resolves as a guest
      // regardless of a valid session cookie.
      headers.Origin = config.public.siteUrl
    } else if (isMutating) {
      await ensureCsrfCookie()
      const token = readCookie('XSRF-TOKEN')
      if (token) headers['X-XSRF-TOKEN'] = token
    }

    return $fetch(path, {
      baseURL: config.public.apiBase,
      credentials: 'include',
      ...options,
      headers,
    })
  }

  /**
   * The universal request function — the only thing a store should call.
   * Never throws; always resolves to a predictable result so a store can
   * just do `const result = await request({...}); if (result.success) ...`
   * without parsing a raw $fetch/Axios-style error.
   *
   * `confirm`/`confirmMessage` gate the request behind a native
   * window.confirm() — see docs/PROJECT_ARCHITECTURE.md §7.5 for why
   * (SweetAlert2 isn't installed; this is the zero-dependency stand-in).
   * Confirmation is opt-in per call — never automatic for PUT/DELETE.
   */
  async function request({
    url,
    method = 'GET',
    params = null,
    data = null,
    formData = false,
    confirm = false,
    confirmMessage = '',
    successMessage = '',
  }) {
    if (confirm && import.meta.client && !window.confirm(confirmMessage)) {
      return { success: false, cancelled: true, message: '', data: null, errors: {}, meta: undefined, status: 0 }
    }

    const path = url + buildQuery(params)
    const body = data ? (formData ? toFormData(data) : data) : undefined

    // SSR → hydration hand-off. Pages fetch in setup (`await store.fetch…()`),
    // which runs once on the server and again in the browser while it
    // hydrates — every page load used to repeat all of its GET requests
    // (9 on the homepage). The server records each GET result in a
    // payload-transferred useState; during hydration the browser takes the
    // result from there instead of the network, once per entry. After
    // hydration (client navigation, filters, refreshes) nothing changes.
    const isGet = method.toUpperCase() === 'GET'

    if (isGet && import.meta.client && ssrResponses && nuxtApp.isHydrating && path in ssrResponses.value) {
      const cached = ssrResponses.value[path]
      delete ssrResponses.value[path]
      return cached
    }

    const result = await send(path, method, body, successMessage)

    if (isGet && import.meta.server && ssrResponses) ssrResponses.value[path] = result

    return result
  }

  async function send(path, method, body, successMessage) {
    try {
      const response = await rawRequest(path, { method, body })

      return {
        success: true,
        cancelled: false,
        message: successMessage || response?.message || 'OK',
        data: response?.data ?? null,
        errors: {},
        meta: response?.meta,
        status: 200,
      }
    } catch (error) {
      const body = error?.data

      return {
        success: false,
        cancelled: false,
        message: body?.message || 'Something went wrong. Please try again.',
        data: null,
        errors: body?.errors || {},
        meta: undefined,
        status: error?.status ?? error?.statusCode ?? 0,
      }
    }
  }

  return { request }
}
