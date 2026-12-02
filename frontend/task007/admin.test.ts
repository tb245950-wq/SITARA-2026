import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAuth } from '../src/auth'
import { router, authGuard } from '../src/router'
import { adminNavigation, useTechnicalAccess } from './access'

function normalized(path: string) { const route = router.resolve(path); return { ...route, name: route.name ?? undefined } }
const localUatEnabled = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
const staff = { id: 7, email: 'technical-fixture@example.invalid' }
function response(status: number, body: unknown = {}) { return { ok: status < 400, status, json: async () => body } as Response }
beforeEach(() => {
  setActivePinia(createPinia())
  vi.stubGlobal('document', { cookie: '' })
  vi.stubGlobal('fetch', vi.fn())
  useAuth().user = staff
  useAuth().restored = true
})
afterEach(() => vi.unstubAllGlobals())
function allow(permissions: string[]) {
  vi.mocked(fetch).mockImplementation(async (input) => String(input) === '/api/auth/user' ? response(200, { user: staff }) : response(200, { permissions }))
}

describe('Existing-router technical administration integration', () => {
  it('registers the four protected routes and does not turn clinical preview routes into administrative privileges', () => {
    for (const item of adminNavigation) {
      const route = router.resolve(item.path)
      expect(route.meta.requiresAuth).toBe(true)
      expect(route.meta.technicalPermission).toBe(item.permission)
    }
    expect(router.resolve('/preview/psychologist').meta.technicalPermission).toBeUndefined()
  })
  it('permits users listing only after checking session and server permission', async () => {
    allow(['users.read'])
    expect(await authGuard(normalized('/admin/users'))).toBe(true)
    expect(fetch).toHaveBeenCalledWith('/api/auth/user', expect.anything())
    expect(fetch).toHaveBeenCalledWith('/api/admin/access', expect.anything())
  })
  it('denies direct navigation even if the user knows a restricted URL', async () => {
    allow(['services.read'])
    expect(await authGuard(normalized('/admin/users'))).toEqual({ name: 'admin-denied' })
    expect(await authGuard(normalized('/admin/roles'))).toEqual({ name: 'admin-denied' })
    expect(await authGuard(normalized('/admin/services'))).toBe(true)
  })
  it('redirects guests to the existing login with the original destination', async () => {
    useAuth().expire()
    expect(await authGuard(normalized('/admin/users'))).toEqual({ name: 'login', query: { redirect: '/admin/users' } })
  })
  it('fails closed on permission service outages without treating an outage as permission denial', async () => {
    allow(['users.read'])
    const access = useTechnicalAccess()
    await access.refresh()
    vi.mocked(fetch).mockImplementation(async (input) => String(input) === '/api/auth/user' ? response(200, { user: staff }) : response(503))
    expect(await authGuard(normalized('/admin/users'))).toEqual({ name: 'admin-unavailable', query: { retry: '/admin/users' } })
    expect(access.permissions).toEqual([])
  })
  it('rechecks changed permissions on subsequent protected navigation', async () => {
    allow(['users.read'])
    expect(await authGuard(normalized('/admin/users'))).toBe(true)
    allow([])
    expect(await authGuard(normalized('/admin/users'))).toEqual({ name: 'admin-denied' })
  })
  it('does not accept a late permission response after account/session changes', async () => {
    let resolve!: (value: Response) => void
    vi.mocked(fetch).mockImplementationOnce(() => new Promise(done => { resolve = done }))
    const access = useTechnicalAccess(), pending = access.refresh()
    useAuth().expire()
    resolve(response(200, { permissions: ['roles.manage'] }))
    await pending
    expect(access.permissions).toEqual([])
  })
  it('redirects the former admin dashboard and services placeholders when explicitly permitted', async () => {
    allow(['patients.registration.read', 'services.read'])
    expect(await authGuard(normalized('/preview/admin'))).toBe('/admin/clinic-dashboard')
    expect(await authGuard(normalized('/preview/admin/layanan'))).toEqual(localUatEnabled
      ? { path: '/admin/exploratory-uat', query: { module: 'patients' } }
      : '/admin/services')
    allow([])
    expect(await authGuard(normalized('/preview/admin'))).toEqual({ name: 'admin-denied' })
  })
  it('filters unrecognized permissions supplied by a malformed backend response', async () => {
    allow(['clinical.read', 'users.read'])
    const access = useTechnicalAccess()
    await access.refresh()
    expect(access.permissions).toEqual(['users.read'])
  })
})
