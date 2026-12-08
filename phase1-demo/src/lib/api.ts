export interface ApiEnvelope<T> {
  data: T
  meta: { request_id?: string; pagination?: PaginationMeta; [key: string]: unknown }
  errors: ApiErrorItem[]
}

export interface ApiErrorItem {
  field: string | null
  code: string
  message: string
}

export interface PaginationMeta {
  current_page: number
  per_page: number
  total: number
  last_page: number
}

export class ApiError extends Error {
  code: string
  status: number
  requestId?: string
  field?: string | null

  constructor(message: string, code: string, status: number, requestId?: string, field?: string | null) {
    super(message)
    this.name = 'ApiError'
    this.code = code
    this.status = status
    this.requestId = requestId
    this.field = field
  }
}

const BASE_URL = (import.meta.env.VITE_API_URL as string | undefined) ?? 'http://127.0.0.1:8000/api/v1'
const TOKEN_KEY = 'jarist-token'

export function getToken(): string | null {
  try {
    return localStorage.getItem(TOKEN_KEY)
  } catch {
    return null
  }
}

export function setToken(token: string | null) {
  try {
    if (token) localStorage.setItem(TOKEN_KEY, token)
    else localStorage.removeItem(TOKEN_KEY)
  } catch {
    // storage unavailable
  }
}

async function request<T>(path: string, options: RequestInit = {}, retry = true): Promise<T> {
  const headers = new Headers(options.headers)
  headers.set('Accept', 'application/json')

  if (!(options.body instanceof FormData)) {
    headers.set('Content-Type', 'application/json')
  }

  const token = getToken()
  if (token) headers.set('Authorization', `Bearer ${token}`)

  const response = await fetch(`${BASE_URL}${path}`, {
    ...options,
    headers,
    credentials: 'omit',
  })

  if (response.status === 401 && retry) {
    setToken(null)
    if (!path.startsWith('/auth/')) {
      window.dispatchEvent(new CustomEvent('jarist:unauthorized'))
    }
  }

  let payload: ApiEnvelope<T> | null = null
  try {
    payload = (await response.json()) as ApiEnvelope<T>
  } catch {
    payload = null
  }

  if (!response.ok || payload?.errors?.length) {
    const error = payload?.errors?.[0]
    throw new ApiError(
      error?.message ?? 'خطایی رخ داد. دوباره تلاش کنید.',
      error?.code ?? 'request_failed',
      response.status,
      payload?.meta?.request_id,
      error?.field ?? null,
    )
  }

  return payload?.data as T
}

export const api = {
  get: <T>(path: string) => request<T>(path),
  post: <T>(path: string, body?: unknown, headers?: Record<string, string>) =>
    request<T>(path, {
      method: 'POST',
      body: body instanceof FormData ? body : JSON.stringify(body ?? {}),
      headers,
    }),
  patch: <T>(path: string, body?: unknown) =>
    request<T>(path, { method: 'PATCH', body: JSON.stringify(body ?? {}) }),
  delete: <T>(path: string) => request<T>(path, { method: 'DELETE' }),
  upload: <T>(path: string, form: FormData) =>
    request<T>(path, { method: 'POST', body: form }),
  baseUrl: BASE_URL,
}
