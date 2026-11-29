import axios, { isAxiosError, type AxiosRequestConfig } from 'axios'

const apiBase = (import.meta.env.VITE_API_URL ?? '').replace(/\/$/, '')

const api = axios.create({
  baseURL: apiBase === '' ? undefined : apiBase,
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
  xsrfCookieName: 'XSRF-TOKEN',
  xsrfHeaderName: 'X-XSRF-TOKEN',
})

export type FieldErrors = Record<string, string[]>

type ErrorBody = {
  message?: string
  errors?: FieldErrors
}

type UnauthorizedHandler = () => void

let onUnauthorized: UnauthorizedHandler | null = null

export function setUnauthorizedHandler(handler: UnauthorizedHandler | null): void {
  onUnauthorized = handler
}

api.interceptors.response.use(
  (response) => response,
  (error: unknown) => {
    const isSessionCheck = isAxiosError(error) && error.config?.url === '/api/user'

    if (isAxiosError(error) && error.response?.status === 401 && !isSessionCheck) {
      onUnauthorized?.()
    }

    return Promise.reject(error)
  },
)

function needsCsrf(method: string): boolean {
  return method !== 'get' && method !== 'head'
}

async function ensureCsrf(): Promise<void> {
  await api.get('/sanctum/csrf-cookie')
}

async function request<T>(config: AxiosRequestConfig, csrfRetried = false): Promise<T> {
  const method = (config.method ?? 'get').toLowerCase()

  if (needsCsrf(method)) {
    await ensureCsrf()
  }

  try {
    const response = await api.request<T>(config)

    return response.data
  } catch (error) {
    if (!csrfRetried && needsCsrf(method) && isAxiosError(error) && error.response?.status === 419) {
      return request<T>(config, true)
    }

    throw error
  }
}

export function fieldErrors(error: unknown): FieldErrors {
  if (!isAxiosError<ErrorBody>(error)) {
    return {}
  }

  const errors = error.response?.data?.errors

  if (!errors || typeof errors !== 'object') {
    return {}
  }

  return errors
}

export function formMessage(error: unknown): string | null {
  if (!isAxiosError<ErrorBody>(error)) {
    return 'Something went wrong.'
  }

  if (error.response?.status === 422 && error.response.data?.errors) {
    return null
  }

  const message = error.response?.data?.message

  if (typeof message === 'string' && message !== '') {
    return message
  }

  return 'Something went wrong.'
}

export const http = {
  get<T>(url: string, params?: Record<string, unknown>): Promise<T> {
    return request<T>({ url, method: 'get', params })
  },

  post<T>(url: string, data?: unknown): Promise<T> {
    return request<T>({ url, method: 'post', data })
  },

  put<T>(url: string, data?: unknown): Promise<T> {
    return request<T>({ url, method: 'put', data })
  },

  delete(url: string): Promise<void> {
    return request<void>({ url, method: 'delete' })
  },
}
