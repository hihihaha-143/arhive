import { ApiError, type AuthResult, type User } from './types'

const TIMEOUT_MS = 8000

function firstError(data: unknown): string | null {
  if (!data || typeof data !== 'object') return null
  const record = data as Record<string, unknown>
  if (typeof record.message === 'string' && record.message) return record.message
  const errors = record.errors
  if (errors && typeof errors === 'object') {
    const first = Object.values(errors as Record<string, unknown>)[0]
    if (Array.isArray(first) && typeof first[0] === 'string') return first[0]
  }
  return null
}

async function request<T>(path: string, options: RequestInit = {}): Promise<T> {
  const controller = new AbortController()
  const timer = setTimeout(() => controller.abort(), TIMEOUT_MS)

  const headers = new Headers(options.headers)
  headers.set('Accept', 'application/json')
  if (options.body && !headers.has('Content-Type')) {
    headers.set('Content-Type', 'application/json')
  }

  const token = localStorage.getItem('token')
  if (token) headers.set('Authorization', `Bearer ${token}`)

  try {
    const response = await fetch(`/api${path}`, { ...options, headers, signal: controller.signal })
    const text = await response.text()

    let data: unknown = null
    if (text) {
      try {
        data = JSON.parse(text)
      } catch {
        throw new ApiError('parse', 'Сервер вернул не JSON', response.status)
      }
    }

    if (!response.ok) {
      throw new ApiError('http', firstError(data) ?? `Ошибка ${response.status}`, response.status)
    }

    return data as T
  } catch (error) {
    if (error instanceof ApiError) throw error
    if (error instanceof DOMException && error.name === 'AbortError') {
      throw new ApiError('timeout', 'Сервер не ответил вовремя')
    }
    throw new ApiError('network', 'Нет связи с сервером')
  } finally {
    clearTimeout(timer)
  }
}

export const api = {
  ping: () => request<{ ok: boolean }>('/ping'),

  register: (body: { name: string; email: string; password: string }) =>
    request<AuthResult>('/register', { method: 'POST', body: JSON.stringify(body) }),

  login: (body: { email: string; password: string }) =>
    request<AuthResult>('/login', { method: 'POST', body: JSON.stringify(body) }),

  me: () => request<{ user: User }>('/me'),

  logout: () => request<{ ok: boolean }>('/logout', { method: 'POST' }),
}
