import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { authGuard, router } from '../src/router'
import { useAuth } from '../src/auth'
import { workspaceKeys, workspaceNavigation } from '../src/workspaces'

const localUatEnabled = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
beforeEach(() => { setActivePinia(createPinia()) })
describe('workspace feature navigation', () => {
  it('gives every menu its own authenticated route', () => {
    for (const workspace of workspaceKeys) {
      const items = workspaceNavigation(workspace)
      expect(new Set(items.map(item => item.path)).size).toBe(items.length)
      for (const item of items) {
        const resolved = router.resolve(item.path)
        expect(resolved.meta.requiresAuth).toBe(true)
        if (item.slug === 'formulir') expect(resolved.name).toBe(workspace === 'tka' ? 'therapist-form-catalog' : 'psychologist-form-catalog')
        else if (item.slug === '') expect(resolved.name).toBe(workspace === 'tka' ? 'therapist-dashboard' : workspace === 'psychologist' ? 'psychologist-dashboard' : localUatEnabled ? 'exploratory-uat-hub' : 'admin-clinic-dashboard')
        else if (workspace === 'admin' && item.slug === 'pendaftaran') {
          expect(item.path).toBe('/admin/registrations')
          expect(resolved.name).toBe('admin-registrations')
          expect(resolved.meta.technicalPermission).toBe('patients.registration.read')
        } else if (workspace === 'admin' && item.slug === 'pasien') expect(resolved.name).toBe(localUatEnabled ? 'exploratory-uat-hub' : 'admin-patients')
        else if (workspace === 'admin' && item.slug === 'janji-antrean') expect(resolved.name).toBe(localUatEnabled ? 'exploratory-uat-hub' : 'admin-appointments-readiness')
        else if (workspace === 'admin' && localUatEnabled) expect(resolved.name).toBe('exploratory-uat-hub')
        else if (workspace === 'tka' && localUatEnabled && ['panduan', 'settings'].includes(item.slug)) expect(resolved.name).toBe('therapist-account')
        else if (workspace === 'psychologist' && localUatEnabled && item.slug === 'settings') expect(resolved.name).toBe('psychologist-account')
        else if (workspace === 'tka' && item.slug === 'jadwal-saya') expect(resolved.name).toBe('therapist-schedule-readiness')
        else if (workspace === 'tka' && item.slug === 'layanan-tka') expect(resolved.name).toBe('therapist-services-readiness')
        else if (workspace === 'tka' && item.slug === 'laporan-harian') expect(resolved.name).toBe('therapist-session-notes-readiness')
        else if (workspace === 'tka' && item.slug === 'evaluasi') expect(resolved.name).toBe('therapist-evaluations-readiness')
        else if (workspace === 'psychologist' && item.slug === 'jadwal-saya') expect(resolved.name).toBe('psychologist-schedule-readiness')
        else if (workspace === 'psychologist' && item.slug === 'kasus') expect(resolved.name).toBe('psychologist-cases-readiness')
        else expect(resolved.name).toBe('workspace-feature')
      }
    }
  })
  it('does not accept features belonging to a different workspace', async () => {
    useAuth().restored = true
    useAuth().user = { id: 1, email: 'synthetic@example.invalid' }
    vi.stubGlobal('document', { cookie: '' })
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true, status: 200, json: async () => ({ user: { id: 1, email: 'synthetic@example.invalid' } }) }))
    try {
      expect(await authGuard(router.resolve('/preview/tka/pendaftaran'))).toBe('/')
      expect(await authGuard(router.resolve('/preview/admin/assessment'))).toBe('/preview/admin')
    } finally { vi.unstubAllGlobals() }
  })

  it('isolates the clinical dashboard and preview routes to their server demo workspace', async () => {
    const auth = useAuth()
    auth.restored = true
    auth.user = { id: 1, email: 'synthetic-therapist@example.invalid', demo_workspace: 'tka' }
    vi.stubGlobal('document', { cookie: '' })
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true, status: 200, json: async () => ({ user: auth.user }) }))
    try {
      expect(await authGuard(router.resolve('/terapis'))).toBe(true)
      expect(await authGuard(router.resolve('/terapis/forms/FORM-009/preview'))).toBe(true)
      expect(await authGuard(router.resolve('/psikolog/forms'))).toBe('/terapis')
      expect(await authGuard(router.resolve('/psikolog/forms/FORM-005/preview'))).toBe('/terapis')
      expect(router.resolve('/terapis/forms/FORM-009/preview').meta.requiresAuth).toBe(true)
      auth.user = { id: 2, email: 'synthetic-admin@example.invalid', demo_workspace: 'admin' }
      expect(await authGuard(router.resolve('/terapis/forms'))).toBe(localUatEnabled ? '/admin/exploratory-uat?module=overview' : '/admin/clinic-dashboard')
      auth.user = { id: 3, email: 'synthetic-technical-admin@example.invalid' }
      expect(await authGuard(router.resolve('/psikolog'))).toBe('/')
    } finally { vi.unstubAllGlobals() }
  })
})
