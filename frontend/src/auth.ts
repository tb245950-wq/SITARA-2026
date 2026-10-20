import { ref } from 'vue'
import { defineStore } from 'pinia'
export interface User { id: number; email: string; demo_workspace?: 'admin' | 'tka' | 'psychologist' }
export class ApiError extends Error {
  status: number
  constructor(status: number) { super(`Request failed (${status})`); this.status = status }
}
export async function api(path: string, method = 'GET', body?: unknown) {
  const token = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.slice(11)
  const response = await fetch(path, {
    method, credentials: 'same-origin', headers: {
      Accept: 'application/json', 'Content-Type': 'application/json',
      ...(token ? { 'X-XSRF-TOKEN': decodeURIComponent(token) } : {}),
    }, ...(body ? { body: JSON.stringify(body) } : {}),
  })
  if (!response.ok) throw new ApiError(response.status)
  return response.status === 204 ? null : response.json()
}
export const useAuth = defineStore('auth', () => {
  const user = ref<User | null>(null), restored = ref(false), loading = ref(false), error = ref('')
  let restoration: Promise<void> | undefined
  async function restore() {
    if (restored.value) return
    if (restoration) return restoration
    restoration = (async () => {
      try { user.value = (await api('/api/auth/user')).user; restored.value = true }
      catch (e) {
        user.value = null
        if (e instanceof ApiError && e.status === 401) restored.value = true
        else throw e
      } finally { restoration = undefined }
    })()
    return restoration
  }
  async function login(email: string, password: string) {
    loading.value = true; error.value = ''
    try {
      await api('/sanctum/csrf-cookie')
      user.value = (await api('/api/auth/login', 'POST', { email, password })).user
      restored.value = true
    } catch (e) {
      error.value = e instanceof ApiError && e.status === 429 ? 'Terlalu banyak percobaan. Tunggu satu menit.' : 'Login gagal. Periksa identitas dan sandi, lalu coba lagi.'
      throw e
    } finally { loading.value = false }
  }
  async function logout() {
    loading.value = true; error.value = ''
    try {
      await api('/sanctum/csrf-cookie'); await api('/api/auth/logout', 'POST')
      user.value = null; restored.value = true
    } catch (e) {
      if (e instanceof ApiError && e.status === 401) { user.value = null; restored.value = true }
      else { error.value = 'Logout gagal. Silakan coba lagi.'; throw e }
    } finally { loading.value = false }
  }
  return { user, restored, loading, error, restore, login, logout }
})
