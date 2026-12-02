import { beforeEach, afterEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { api, onUnauthorized, useAuth } from '../src/auth'
import { authGuard, router, safeRedirect, sessionHome } from '../src/router'

const user = { id: 1, email: 'dummy@example.invalid' }
const localUatEnabled = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
function reply(status: number, body?: unknown) {
  return { ok: status < 400, status, json: async () => body } as Response
}
beforeEach(() => {
  setActivePinia(createPinia())
  vi.stubGlobal('document', { cookie: 'XSRF-TOKEN=synthetic%3D' })
  vi.stubGlobal('fetch', vi.fn())
})
afterEach(() => vi.unstubAllGlobals())
describe('SPA session foundation', () => {
  it('uses only supported server demo metadata for the development landing page', () => {
    useAuth().user = { ...user, demo_workspace: 'admin' }
    expect(sessionHome()).toBe(localUatEnabled ? '/admin/exploratory-uat?module=overview' : '/admin/clinic-dashboard')
    useAuth().user = { ...user, demo_workspace: 'tka' }
    expect(sessionHome()).toBe('/terapis')
    useAuth().user = { ...user, demo_workspace: 'psychologist' }
    expect(sessionHome()).toBe('/psikolog')
    useAuth().user = user
    expect(sessionHome()).toBe('/')
  })
  it('keeps recovery/support public even when session restoration is unavailable', async () => {
    vi.mocked(fetch).mockRejectedValue(new Error('offline'))
    for (const path of ['/forgot-password', '/reset-password', '/support']) {
      expect(await authGuard(router.resolve(path))).toBe(true)
      expect(router.resolve(path).meta.requiresAuth).not.toBe(true)
    }
  })
  it('restores the current user once, including concurrent guards', async () => {
    vi.mocked(fetch).mockResolvedValue(reply(200, { user }))
    const auth = useAuth()
    await Promise.all([auth.restore(), auth.restore()])
    await auth.restore()
    expect(auth.user).toEqual(user); expect(fetch).toHaveBeenCalledTimes(1)
  })
  it('revalidates an authenticated user before protected navigation', async () => {
    const auth = useAuth(); auth.user = user; auth.restored = true
    vi.mocked(fetch).mockResolvedValue(reply(401))
    expect(await authGuard(router.resolve('/preview/admin/pendaftaran'))).toEqual({ name: 'login', query: { redirect: '/preview/admin/pendaftaran' } })
    expect(auth.user).toBeNull()
  })
  it('does not restore a user from a response received after logout', async () => {
    let resolve!: (response: Response) => void
    vi.mocked(fetch).mockImplementationOnce(() => new Promise<Response>(done => { resolve = done }))
    const auth = useAuth(), pending = auth.restore(true)
    auth.expire()
    resolve(reply(200, { user }))
    await pending
    expect(auth.user).toBeNull()
  })
  it('notifies session expiry for 401 but not permission denial and unsubscribes', async () => {
    const listener = vi.fn(), unsubscribe = onUnauthorized(listener)
    try {
      vi.mocked(fetch).mockResolvedValueOnce(reply(403)).mockResolvedValue(reply(401))
      await expect(api('/api/security/audit')).rejects.toThrow()
      expect(listener).not.toHaveBeenCalled()
      await expect(api('/api/auth/user')).rejects.toThrow()
      expect(listener).toHaveBeenCalledTimes(1)
      unsubscribe()
      await expect(api('/api/auth/user')).rejects.toThrow()
      expect(listener).toHaveBeenCalledTimes(1)
    } finally { unsubscribe() }
  })
  it('redirects unauthenticated protected navigation with the return path', async () => {
    vi.mocked(fetch).mockResolvedValue(reply(401))
    expect(await authGuard(router.resolve('/preview/admin'))).toEqual({ name: 'login', query: { redirect: '/preview/admin' } })
    expect(useAuth().user).toBeNull()
  })
  it('requires a restored session even for development previews', async () => {
    vi.mocked(fetch).mockResolvedValue(reply(401))
    for (const workspace of ['admin', 'psychologist', 'tka']) {
      const path = `/preview/${workspace}`
      expect(router.resolve(path).meta.requiresAuth).toBe(true)
      expect(await authGuard(router.resolve(path))).toEqual({ name: 'login', query: { redirect: path } })
    }
  })
  it('fails closed on restoration outages and permits retry', async () => {
    const therapist = { ...user, demo_workspace: 'tka' as const }
    vi.mocked(fetch).mockRejectedValueOnce(new Error('offline')).mockResolvedValue(reply(200, { user: therapist }))
    expect(await authGuard(router.resolve('/preview/tka'))).toMatchObject({ name: 'login' })
    expect(useAuth().restored).toBe(false)
    expect(await authGuard(router.resolve('/preview/tka'))).toBe(true)
  })
  it('redirects authenticated login navigation to a safe internal path', async () => {
    vi.mocked(fetch).mockResolvedValue(reply(200, { user }))
    expect(await authGuard(router.resolve('/login?redirect=%2F'))).toBe('/')
    for (const value of ['https://evil.invalid', '//evil.invalid', '/\\evil.invalid', '/login', null]) expect(safeRedirect(value)).toBe('/')
  })
  it('initializes CSRF before login and keeps only user state', async () => {
    vi.mocked(fetch).mockResolvedValueOnce(reply(204)).mockResolvedValueOnce(reply(200, { user }))
    const auth = useAuth()
    await auth.login(user.email, 'synthetic-password')
    expect(vi.mocked(fetch).mock.calls[0]?.[0]).toBe('/sanctum/csrf-cookie')
    expect(vi.mocked(fetch).mock.calls[1]?.[1]).toMatchObject({ credentials: 'same-origin', headers: { 'X-XSRF-TOKEN': 'synthetic=' } })
    expect(JSON.parse(vi.mocked(fetch).mock.calls[1]?.[1]?.body as string)).toEqual({ email: user.email, password: 'synthetic-password' })
    expect(auth.user).toEqual(user); expect(auth.loading).toBe(false)
    expect(JSON.stringify(auth.$state)).not.toContain('synthetic-password')
  })
  it('shows generic login errors and throttling state', async () => {
    vi.mocked(fetch).mockResolvedValueOnce(reply(204)).mockResolvedValueOnce(reply(429))
    const auth = useAuth()
    await expect(auth.login(user.email, 'synthetic')).rejects.toThrow()
    expect(auth.error).toContain('Terlalu banyak'); expect(auth.loading).toBe(false); expect(auth.user).toBeNull()
  })
  it('clears state after logout but preserves it on server failure for retry', async () => {
    const auth = useAuth(); auth.user = user
    vi.mocked(fetch).mockResolvedValueOnce(reply(204)).mockResolvedValueOnce(reply(500))
    await expect(auth.logout()).rejects.toThrow(); expect(auth.user).toEqual(user)
    vi.mocked(fetch).mockResolvedValue(reply(204))
    await auth.logout(); expect(auth.user).toBeNull(); expect(auth.loading).toBe(false)
  })
})
