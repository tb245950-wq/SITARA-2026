import { createRouter, createWebHistory, createMemoryHistory, type RouteLocationNormalized } from 'vue-router'
import { useAuth } from './auth'
import Login from './views/Login.vue'
import Home from './views/Home.vue'
import OperationsReadiness from './views/OperationsReadiness.vue'
import { adminRoutes, technicalAdminGuard } from '../task007/routes'
import { workspaceKeys, workspaceNavigation, type WorkspaceKey } from './workspaces'
const localUatEnabled = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
const adminUatModules: Record<string, string> = {
  'pendaftaran': 'overview', 'pasien': 'patients', 'pasien-rm': 'patients', 'janji-antrean': 'appointments',
  'kehadiran': 'appointments', 'pembayaran': 'payments', 'paket-tka': 'packages', 'pengingat': 'reminders',
  'reminder': 'reminders', 'rekap': 'reports', 'impor-data': 'imports', 'settings': 'settings',
  'dokumen': 'notifications', 'layanan': 'patients',
}
export function safeRedirect(value: unknown): string {
  return typeof value === 'string' && value.startsWith('/') && !value.startsWith('//') && !value.includes('\\') && value !== '/login' ? value : '/'
}
export function sessionHome(): string {
  const workspace = useAuth().user?.demo_workspace
  if (workspace === 'tka') return '/terapis'
  if (workspace === 'psychologist') return '/psikolog'
  if (workspace === 'admin') return localUatEnabled ? '/admin/exploratory-uat?module=overview' : '/admin/clinic-dashboard'
  return '/'
}
export async function authGuard(to: RouteLocationNormalized) {
  const auth = useAuth()
  try { await auth.restore(Boolean(auth.user)) }
  catch { return !to.meta.requiresAuth ? true : { name: 'login', query: { redirect: to.fullPath, unavailable: '1' } } }
  if (to.meta.requiresAuth && !auth.user) return { name: 'login', query: { redirect: to.fullPath } }
  if (to.name === 'home' && auth.user) {
    const home = sessionHome()
    if (home !== '/') return home
  }
  if ((to.name === 'workspace-preview' || to.name === 'workspace-feature') && to.params.workspace !== 'admin') {
    const key = to.params.workspace as WorkspaceKey
    if (!workspaceKeys.includes(key) || auth.user?.demo_workspace !== key) return sessionHome()
  }
  const requiredWorkspace = to.meta.demoWorkspace
  if (typeof requiredWorkspace === 'string' && auth.user?.demo_workspace !== requiredWorkspace) return sessionHome()
  if (to.name === 'login' && auth.user) return to.query.redirect && to.query.redirect !== '/' ? safeRedirect(to.query.redirect) : sessionHome()
  if (localUatEnabled && to.name === 'workspace-feature' && to.params.workspace === 'admin') {
    const module = adminUatModules[String(to.params.feature)]
    if (module) return { path: '/admin/exploratory-uat', query: { module } }
  }
  const legacyAdminService = to.path === '/preview/admin/layanan'
  if (to.name === 'workspace-feature' && !legacyAdminService) {
    const key = to.params.workspace as WorkspaceKey
    if (!workspaceKeys.includes(key) || !workspaceNavigation(key).some(item => item.slug === to.params.feature)) return `/preview/${key}`
  }
  return technicalAdminGuard(to)
}
export const router = createRouter({ history: typeof window === 'undefined' ? createMemoryHistory() : createWebHistory(), routes: [
  { path: '/login', name: 'login', component: Login },
  { path: '/forgot-password', name: 'forgot-password', component: () => import('./views/ForgotPassword.vue') },
  { path: '/reset-password', name: 'reset-password', component: () => import('./views/ResetPassword.vue') },
  { path: '/support', name: 'support', component: () => import('./views/Support.vue') },
  ...adminRoutes,
  { path: '/pendaftaran/:category(anak|dewasa)', name: 'public-registration', component: () => import('./views/PublicRegistration.vue') },
  { path: '/admin/appointments', name: 'admin-appointments-readiness', component: localUatEnabled ? () => import('./views/ExploratoryUatHub.vue') : OperationsReadiness, props: localUatEnabled ? undefined : { workspace: 'admin', moduleKey: 'appointments_attendance', title: 'Janji & Kehadiran', description: 'Status kesiapan pengelolaan jadwal dan kehadiran JMC.' }, meta: { requiresAuth: true, demoWorkspace: 'admin' } },
  ...(localUatEnabled ? [{ path: '/admin/exploratory-uat', name: 'exploratory-uat-hub', component: () => import('./views/ExploratoryUatHub.vue'), meta: { requiresAuth: true, demoWorkspace: 'admin' } }] : []),
  ...(localUatEnabled ? [
    { path: '/terapis/account', name: 'therapist-account', component: () => import('./views/ClinicalAccount.vue'), props: { workspace: 'tka' }, meta: { requiresAuth: true, demoWorkspace: 'tka' } },
    { path: '/psikolog/account', name: 'psychologist-account', component: () => import('./views/ClinicalAccount.vue'), props: { workspace: 'psychologist' }, meta: { requiresAuth: true, demoWorkspace: 'psychologist' } },
  ] : []),
  { path: '/terapis/schedule', name: 'therapist-schedule-readiness', component: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? () => import('./views/ClinicalUatWorkspace.vue') : OperationsReadiness, props: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? { workspace: 'tka' } : { workspace: 'tka', moduleKey: 'appointments_attendance', title: 'Jadwal Saya', description: 'Status kesiapan jadwal dan sesi yang ditugaskan kepada Anda.' }, meta: { requiresAuth: true, demoWorkspace: 'tka' } },
  { path: '/terapis/services', name: 'therapist-services-readiness', component: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? () => import('./views/ClinicalUatWorkspace.vue') : OperationsReadiness, props: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? { workspace: 'tka' } : { workspace: 'tka', moduleKey: 'patient_service_assignment', title: 'Layanan TKA', description: 'Status kesiapan layanan dan penugasan pasien.' }, meta: { requiresAuth: true, demoWorkspace: 'tka' } },
  { path: '/psikolog/schedule', name: 'psychologist-schedule-readiness', component: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? () => import('./views/ClinicalUatWorkspace.vue') : OperationsReadiness, props: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? { workspace: 'psychologist' } : { workspace: 'psychologist', moduleKey: 'appointments_attendance', title: 'Jadwal Saya', description: 'Status kesiapan jadwal yang ditugaskan kepada psikolog.' }, meta: { requiresAuth: true, demoWorkspace: 'psychologist' } },
  { path: '/psikolog/cases', name: 'psychologist-cases-readiness', component: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? () => import('./views/ClinicalUatWorkspace.vue') : OperationsReadiness, props: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? { workspace: 'psychologist' } : { workspace: 'psychologist', moduleKey: 'administrative_session_history', title: 'Kasus', description: 'Status kesiapan ringkasan administratif kasus dan riwayat sesi.' }, meta: { requiresAuth: true, demoWorkspace: 'psychologist' } },
  { path: '/psikolog/cases/:caseId', name: 'psychologist-case-readiness', component: localUatEnabled ? () => import('./views/ClinicalUatWorkspace.vue') : OperationsReadiness, props: localUatEnabled ? route => ({ workspace: 'psychologist', appointmentId: Number(route.params.caseId) }) : { workspace: 'psychologist', moduleKey: 'administrative_session_history', title: 'Detail Kasus', description: 'Konteks administratif kasus belum dapat dibuka sampai aturan akses dan riwayat disetujui.' }, meta: { requiresAuth: true, demoWorkspace: 'psychologist' } },
  { path: '/terapis/documents', name: 'therapist-documents-readiness', component: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? () => import('./views/ClinicalUatWorkspace.vue') : OperationsReadiness, props: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? { workspace: 'tka' } : { workspace: 'tka', moduleKey: 'clinical_documents', title: 'Dokumen Klinis', description: 'Status kesiapan dokumentasi sesi dan evaluasi terapi.' }, meta: { requiresAuth: true, demoWorkspace: 'tka' } },
  { path: '/terapis/session-notes', name: 'therapist-session-notes-readiness', component: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? () => import('./views/ClinicalUatWorkspace.vue') : OperationsReadiness, props: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? { workspace: 'tka' } : { workspace: 'tka', moduleKey: 'clinical_documents', title: 'Catatan Sesi', description: 'Status kesiapan pencatatan klinis sesi terapi.' }, meta: { requiresAuth: true, demoWorkspace: 'tka' } },
  { path: '/terapis/evaluations', name: 'therapist-evaluations-readiness', component: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? () => import('./views/ClinicalUatWorkspace.vue') : OperationsReadiness, props: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? { workspace: 'tka' } : { workspace: 'tka', moduleKey: 'clinical_documents', title: 'Evaluasi', description: 'Status kesiapan evaluasi layanan terapi.' }, meta: { requiresAuth: true, demoWorkspace: 'tka' } },
  { path: '/psikolog/documents', name: 'psychologist-documents-readiness', component: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? () => import('./views/ClinicalUatWorkspace.vue') : OperationsReadiness, props: import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true' ? { workspace: 'psychologist' } : { workspace: 'psychologist', moduleKey: 'clinical_documents', title: 'Dokumen Klinis', description: 'Status kesiapan dokumen pemeriksaan dan kasus psikologi.' }, meta: { requiresAuth: true, demoWorkspace: 'psychologist' } },
  { path: '/terapis', name: 'therapist-dashboard', component: () => import('./views/ClinicalDashboard.vue'), props: { workspace: 'tka' }, meta: { requiresAuth: true, demoWorkspace: 'tka' } },
  { path: '/terapis/forms', name: 'therapist-form-catalog', component: () => import('./views/ClinicalFormCatalog.vue'), props: { workspace: 'tka' }, meta: { requiresAuth: true, demoWorkspace: 'tka' } },
  { path: '/terapis/forms/:code/preview', name: 'therapist-form-preview', component: () => import('./views/ClinicalFormPreview.vue'), props: { workspace: 'tka' }, meta: { requiresAuth: true, demoWorkspace: 'tka' } },
  { path: '/psikolog', name: 'psychologist-dashboard', component: () => import('./views/ClinicalDashboard.vue'), props: { workspace: 'psychologist' }, meta: { requiresAuth: true, demoWorkspace: 'psychologist' } },
  { path: '/psikolog/forms', name: 'psychologist-form-catalog', component: () => import('./views/ClinicalFormCatalog.vue'), props: { workspace: 'psychologist' }, meta: { requiresAuth: true, demoWorkspace: 'psychologist' } },
  { path: '/psikolog/forms/:code/preview', name: 'psychologist-form-preview', component: () => import('./views/ClinicalFormPreview.vue'), props: { workspace: 'psychologist' }, meta: { requiresAuth: true, demoWorkspace: 'psychologist' } },
  { path: '/', name: 'home', component: Home },
  ...(import.meta.env.DEV ? [{ path: '/preview/:workspace(admin|psychologist|tka)', name: 'workspace-preview', component: () => import('./views/WorkspacePreview.vue'), meta: { requiresAuth: true } }, { path: '/preview/:workspace(admin|psychologist|tka)/:feature', name: 'workspace-feature', component: () => import('./views/WorkspaceFeature.vue'), meta: { requiresAuth: true } }] : []),
  { path: '/:pathMatch(.*)*', redirect: '/' },
] })
router.beforeEach(authGuard)
