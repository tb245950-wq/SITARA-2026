import { ref, watch } from 'vue'
import { defineStore } from 'pinia'
import { api, onUnauthorized, useAuth } from '../src/auth'

export const technicalPermissions = ['dashboard.read', 'users.read', 'users.write', 'services.read', 'services.write', 'roles.manage', 'patients.read', 'patients.registration.read', 'patients.registration.create', 'patients.registration.update', 'patients.registration.confirm'] as const
export type TechnicalPermission = typeof technicalPermissions[number]
export const adminNavigation: { path: string; label: string; permission: TechnicalPermission }[] = [
  { path: '/admin/dashboard', label: 'Dashboard Administrasi', permission: 'dashboard.read' },
  { path: '/admin/users', label: 'Pengguna Internal', permission: 'users.read' },
  { path: '/admin/services', label: 'Katalog Layanan', permission: 'services.read' },
  { path: '/admin/roles', label: 'Peran & Izin Teknis', permission: 'roles.manage' },
  { path: '/admin/registrations', label: 'Pendaftaran Pasien', permission: 'patients.registration.read' },
]

export const useTechnicalAccess = defineStore('technical-access', () => {
  const auth = useAuth(), permissions = ref<string[]>([]), loading = ref(false)
  let revision = 0, pending: Promise<void> | undefined
  function clear() { revision++; permissions.value = []; pending = undefined; loading.value = false }
  watch(() => auth.user?.id, clear, { flush: 'sync' })
  onUnauthorized(clear)
  function can(permission: string) { return permissions.value.includes(permission) }
  async function refresh() {
    if (!auth.user) { clear(); return }
    if (pending) return pending
    const ticket = revision, owner = auth.user.id
    loading.value = true
    pending = (async () => {
      try {
        const data = await api('/api/admin/access')
        if (ticket !== revision || auth.user?.id !== owner) return
        permissions.value = Array.isArray(data.permissions) ? data.permissions.filter((p: unknown): p is TechnicalPermission => typeof p === 'string' && technicalPermissions.includes(p as TechnicalPermission)) : []
      } catch (error) {
        if (ticket === revision) permissions.value = []
        throw error
      } finally { if (ticket === revision) { pending = undefined; loading.value = false } }
    })()
    return pending
  }
  return { permissions, loading, can, refresh, clear }
})
