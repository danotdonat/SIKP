/**
 * Klien HTTP terpusat untuk REST API v1 SIKP.
 * Semua komponen wajib memanggil API lewat service di folder ini (bukan fetch langsung),
 * agar penanganan token Sanctum, amplop respons, dan error 401 seragam.
 */

export interface ApiMeta {
  page?: number
  per_page?: number
  total?: number
  total_pages?: number
  last_page?: number
}

export interface ApiSuccess<T> {
  success: true
  message?: string
  data: T
  meta?: ApiMeta
}

export interface ApiErrorBody {
  success: false
  error: {
    code: string
    message: string
    details?: Record<string, string[]> | Record<string, unknown>
  }
}

export class ApiError extends Error {
  status: number
  code: string
  details?: Record<string, unknown>

  constructor(status: number, code: string, message: string, details?: Record<string, unknown>) {
    super(message)
    this.status = status
    this.code = code
    this.details = details
  }

  /** Pesan validasi per field (format Laravel: { field: [pesan] }). */
  fieldErrors(): Record<string, string> {
    const out: Record<string, string> = {}
    if (!this.details) return out
    for (const [k, v] of Object.entries(this.details)) {
      if (Array.isArray(v) && v.length) out[k] = String(v[0])
    }
    return out
  }
}

export const API_BASE_URL: string = import.meta.env.VITE_API_BASE_URL || '/api/v1'
const TOKEN_KEY = 'sikp_token'

// Token disimpan di sessionStorage secara default (hilang saat tab ditutup) dan di
// localStorage hanya bila pengguna memilih "Ingat saya", karena perangkat ponsel sering dipakai bergantian.
export const tokenStorage = {
  get(): string | null {
    return sessionStorage.getItem(TOKEN_KEY) ?? localStorage.getItem(TOKEN_KEY)
  },
  set(token: string, remember: boolean) {
    this.clear()
    ;(remember ? localStorage : sessionStorage).setItem(TOKEN_KEY, token)
  },
  clear() {
    sessionStorage.removeItem(TOKEN_KEY)
    localStorage.removeItem(TOKEN_KEY)
  },
}

let unauthorizedHandler: (() => void) | null = null
export function onUnauthorized(handler: () => void) {
  unauthorizedHandler = handler
}

type Query = Record<string, string | number | boolean | null | undefined>

function buildUrl(path: string, query?: Query): string {
  const url = `${API_BASE_URL}${path}`
  if (!query) return url
  const params = new URLSearchParams()
  for (const [k, v] of Object.entries(query)) {
    if (v === undefined || v === null || v === '') continue
    params.append(k, String(v))
  }
  const qs = params.toString()
  return qs ? `${url}?${qs}` : url
}

function requestId(): string {
  return typeof crypto !== 'undefined' && 'randomUUID' in crypto
    ? crypto.randomUUID()
    : `${Date.now()}-${Math.random().toString(16).slice(2)}`
}

async function raw(method: string, path: string, opts: { query?: Query; body?: unknown } = {}): Promise<Response> {
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-Request-Id': requestId(),
  }
  const token = tokenStorage.get()
  if (token) headers.Authorization = `Bearer ${token}`

  let body: BodyInit | undefined
  if (opts.body instanceof FormData) {
    body = opts.body
  } else if (opts.body !== undefined) {
    headers['Content-Type'] = 'application/json'
    body = JSON.stringify(opts.body)
  }

  let res: Response
  try {
    res = await fetch(buildUrl(path, opts.query), { method, headers, body })
  } catch {
    throw new ApiError(0, 'NETWORK_ERROR', 'Tidak dapat terhubung ke server SIKP. Periksa koneksi Tailscale/internet Anda.')
  }

  if (res.status === 401 && token) {
    unauthorizedHandler?.()
  }
  return res
}

async function parseError(res: Response): Promise<ApiError> {
  try {
    const json = (await res.json()) as Partial<ApiErrorBody> & { message?: string; errors?: Record<string, string[]> }
    if (json.error) {
      return new ApiError(res.status, json.error.code, json.error.message, json.error.details as Record<string, unknown>)
    }
    // Fallback format validasi bawaan Laravel
    if (json.errors) return new ApiError(res.status, 'VALIDATION_ERROR', json.message ?? 'Data tidak valid', json.errors)
    return new ApiError(res.status, 'HTTP_' + res.status, json.message ?? `Terjadi kesalahan (${res.status})`)
  } catch {
    return new ApiError(res.status, 'HTTP_' + res.status, `Terjadi kesalahan server (${res.status})`)
  }
}

export async function request<T>(method: string, path: string, opts: { query?: Query; body?: unknown } = {}): Promise<ApiSuccess<T>> {
  const res = await raw(method, path, opts)
  if (!res.ok) throw await parseError(res)
  const json = (await res.json()) as ApiSuccess<T> | ApiErrorBody
  if (json && json.success === false) {
    const e = json
    throw new ApiError(res.status, e.error.code, e.error.message, e.error.details as Record<string, unknown>)
  }
  return json as ApiSuccess<T>
}

/** Mengambil berkas terlindungi (PDF/gambar) sebagai Blob dengan Bearer token. */
export async function requestBlob(path: string, query?: Query): Promise<{ blob: Blob; filename: string | null }> {
  const res = await raw('GET', path, { query })
  if (!res.ok) throw await parseError(res)
  const cd = res.headers.get('Content-Disposition') ?? ''
  const m = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(cd)
  return { blob: await res.blob(), filename: m ? decodeURIComponent(m[1]) : null }
}

export const http = {
  get: <T>(path: string, query?: Query) => request<T>('GET', path, { query }),
  post: <T>(path: string, body?: unknown) => request<T>('POST', path, { body }),
  put: <T>(path: string, body?: unknown) => request<T>('PUT', path, { body }),
  patch: <T>(path: string, body?: unknown) => request<T>('PATCH', path, { body }),
}
