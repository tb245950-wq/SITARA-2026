import { beforeEach, afterEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAuth } from '../src/auth'
import { authGuard, router, safeRedirect, sessionHome } from '../src/router'

const user = { id: 1, email: 'dummy@example.invalid' }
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
    for (const workspace of ['admin', 'tka', 'psychologist'] as const) {
      useAuth().user = { ...user, demo_workspace: workspace }
      expect(sessionHome()).toBe(`/preview/${workspace}`)
    }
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
  it('redirects unauthenticated protected navigation with the return path', async () => {
    vi.mocked(fetch).mockResolvedValue(reply(401))
    expect(await authGuard(router.resolve('/'))).toEqual({ name: 'login', query: { redirect: '/' } })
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
    vi.mocked(fetch).mockRejectedValueOnce(new Error('offline')).mockResolvedValue(reply(200, { user }))
    expect(await authGuard(router.resolve('/'))).toMatchObject({ name: 'login' })
    expect(useAuth().restored).toBe(false)
    expect(await authGuard(router.resolve('/'))).toBe(true)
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
