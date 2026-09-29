/**
 * Universal API request function for the admin panel, built on top of the
 * Sanctum SPA cookie-auth flow documented in docs/PROJECT_ARCHITECTURE.md
 * §5.5: fetch the CSRF cookie once, echo it back as X-XSRF-TOKEN on
 * mutating requests, always send credentials. No SSR here, so no
 * cookie-forwarding wrinkle — the browser handles it.
 *
 * This is the ONLY place in the app that calls fetch(). Stores call
 * apiRequest({ url, method, params, data, formData, confirm,
 * confirmMessage, successMessage }) and get back a plain, never-thrown
 * result: { success, message, data, errors, meta, status, cancelled }.
 */
const API_BASE = import.meta.env.VITE_API_BASE || 'http://localhost:8000/api/v1'
const API_ROOT = import.meta.env.VITE_API_ROOT || 'http://localhost:8000'

function readCookie(name) {
  const match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'))
  return match ? decodeURIComponent(match[1]) : null
}

async function ensureCsrfCookie() {
  if (readCookie('XSRF-TOKEN')) return

  await fetch(`${API_ROOT}/sanctum/csrf-cookie`, { credentials: 'include' })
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

async function rawRequest(path, { method, body }) {
  const isMutating = !['GET', 'HEAD'].includes(method)
  const headers = { Accept: 'application/json' }

  const hasJsonBody = body !== undefined && !(body instanceof FormData)
  if (hasJsonBody) headers['Content-Type'] = 'application/json'

  if (isMutating) {
    await ensureCsrfCookie()
    const token = readCookie('XSRF-TOKEN')
    if (token) headers['X-XSRF-TOKEN'] = token
  }

  const response = await fetch(`${API_BASE}${path}`, {
    method,
    credentials: 'include',
    headers,
    body: hasJsonBody ? JSON.stringify(body) : body,
  })

  const payload = await response.json().catch(() => null)

  return { response, payload }
}

/**
 * The universal request function — the only thing a store should call.
 * Never throws; always resolves to a predictable result so a store can
 * just do `const result = await apiRequest({...}); if (result.success) ...`
 * without parsing a raw fetch Response/error.
 *
 * `confirm`/`confirmMessage` gate the request behind a native
 * window.confirm() — see docs/PROJECT_ARCHITECTURE.md §7.5 for why
 * (SweetAlert2 isn't installed; this is the zero-dependency stand-in).
 * Confirmation is opt-in per call — never automatic for PUT/DELETE.
 */
export async function apiRequest({
  url,
  method = 'GET',
  params = null,
  data = null,
  formData = false,
  confirm = false,
  confirmMessage = '',
  successMessage = '',
}) {
  if (confirm && !window.confirm(confirmMessage)) {
    return { success: false, cancelled: true, message: '', data: null, errors: {}, meta: undefined, status: 0 }
  }

  const path = url + buildQuery(params)
  const body = data ? (formData ? toFormData(data) : data) : undefined

  try {
    const { response, payload } = await rawRequest(path, { method: method.toUpperCase(), body })

    if (!response.ok) {
      return {
        success: false,
        cancelled: false,
        message: payload?.message || 'Something went wrong. Please try again.',
        data: null,
        errors: payload?.errors || {},
        meta: undefined,
        status: response.status,
      }
    }

    return {
      success: true,
      cancelled: false,
      message: successMessage || payload?.message || 'OK',
      data: payload?.data ?? null,
      errors: {},
      meta: payload?.meta,
      status: response.status,
    }
  } catch {
    return {
      success: false,
      cancelled: false,
      message: 'Network error. Please check your connection and try again.',
      data: null,
      errors: {},
      meta: undefined,
      status: 0,
    }
  }
}
