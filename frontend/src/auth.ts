import { ref } from 'vue'
import { defineStore } from 'pinia'
export interface User { id: number; email: string; demo_workspace?: 'admin' | 'tka' | 'psychologist' }
export class ApiError extends Error {
  status: number
  constructor(status: number) { super(`Request failed (${status})`); this.status = status }
}
type UnauthorizedListener = () => void
const unauthorizedListeners = new Set<UnauthorizedListener>()
let sessionRevision = 0
export function onUnauthorized(listener: UnauthorizedListener) {
  unauthorizedListeners.add(listener)
  return () => { unauthorizedListeners.delete(listener) }
}
export async function api(path: string, method = 'GET', body?: unknown, extraHeaders: Record<string, string> = {}) {
  const revision = sessionRevision
  const token = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.slice(11)
  const response = await fetch(path, {
    method, credentials: 'same-origin', headers: {
      Accept: 'application/json', 'Content-Type': 'application/json',
      ...(token ? { 'X-XSRF-TOKEN': decodeURIComponent(token) } : {}),
      ...extraHeaders,
    }, ...(body ? { body: JSON.stringify(body) } : {}),
  })
  if (!response.ok) {
    if (response.status === 401 && revision === sessionRevision) {
      for (const listener of unauthorizedListeners) listener()
    }
    throw new ApiError(response.status)
  }
  return response.status === 204 ? null : response.json()
}
export const useAuth = defineStore('auth', () => {
  const user = ref<User | null>(null), restored = ref(false), loading = ref(false), error = ref('')
  let restoration: Promise<void> | undefined
  async function restore(force = false) {
    if (restored.value && !force) return
    if (restoration) return restoration
    const revision = sessionRevision
    restoration = (async () => {
      try {
        const result = await api('/api/auth/user')
        if (revision !== sessionRevision) return
        user.value = result.user; restored.value = true
      }
      catch (e) {
        if (revision !== sessionRevision) return
        user.value = null; restored.value = false
        if (e instanceof ApiError && e.status === 401) restored.value = true
        else throw e
      } finally { restoration = undefined }
    })()
    return restoration
  }
  function expire() {
    sessionRevision++
    user.value = null; restored.value = true; error.value = ''
  }
  async function login(email: string, password: string) {
    loading.value = true; error.value = ''
    try {
      await api('/sanctum/csrf-cookie')
      const result = await api('/api/auth/login', 'POST', { email, password })
      sessionRevision++
      user.value = result.user; restored.value = true
    } catch (e) {
      error.value = e instanceof ApiError && e.status === 429 ? 'Terlalu banyak percobaan. Tunggu satu menit.' : 'Login gagal. Periksa identitas dan sandi, lalu coba lagi.'
      throw e
    } finally { loading.value = false }
  }
  async function logout() {
    loading.value = true; error.value = ''
    try {
      await api('/sanctum/csrf-cookie'); await api('/api/auth/logout', 'POST')
      expire()
    } catch (e) {
      if (e instanceof ApiError && e.status === 401) { expire() }
      else { error.value = 'Logout gagal. Silakan coba lagi.'; throw e }
    } finally { loading.value = false }
  }
  return { user, restored, loading, error, restore, login, logout, expire }
})
