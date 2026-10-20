import { afterEach, describe, expect, it, vi } from 'vitest'
import { fetchHealth } from '../src/health'

const healthy = { service: 'sitara-api', status: 'ok', checks: { postgres: 'ok', redis: 'ok' } }
afterEach(() => vi.unstubAllGlobals())

describe('foundation health client', () => {
  it('requests the same-origin API and returns health JSON', async () => {
    const fetchMock = vi.fn().mockResolvedValue(new Response(JSON.stringify(healthy)))
    vi.stubGlobal('fetch', fetchMock)
    expect(await fetchHealth()).toEqual(healthy)
    expect(fetchMock).toHaveBeenCalledWith('/api/health', expect.objectContaining({ headers: { Accept: 'application/json' } }))
  })
  it('rejects an unavailable API', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response('{}', { status: 503 })))
    await expect(fetchHealth()).rejects.toThrow('Health request failed')
  })
  it('propagates network failures', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('network failed')))
    await expect(fetchHealth()).rejects.toThrow('network failed')
  })
})
