export interface Health {
  service: 'sitara-api'
  status: 'ok' | 'degraded'
  checks: { postgres: 'ok' | 'failed'; redis: 'ok' | 'failed' }
}

export async function fetchHealth(): Promise<Health> {
  const response = await fetch('/api/health', {
    headers: { Accept: 'application/json' },
    signal: AbortSignal.timeout(5000),
  })
  if (!response.ok) throw new Error('Health request failed')
  return response.json() as Promise<Health>
}
