import axios from 'axios'
import { useAuthStore } from '../store/auth'

export class ApiError extends Error {
  readonly code: string
  readonly status: number

  constructor(code: string, message: string, status: number) {
    super(message)
    this.name = 'ApiError'
    this.code = code
    this.status = status
  }
}

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api/v1',
})

api.interceptors.request.use((config) => {
  const token = useAuthStore.getState().token
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error: unknown) => {
    if (!axios.isAxiosError(error)) throw error
    const status = error.response?.status ?? 0
    const body = error.response?.data as { error?: { code?: string; message?: string } } | undefined
    if (status === 401) useAuthStore.getState().clear()
    throw new ApiError(
      body?.error?.code ?? 'NETWORK_ERROR',
      body?.error?.message ?? 'Tidak dapat terhubung ke server.',
      status,
    )
  },
)
