import type { RouteLocationNormalized, RouteRecordRaw } from 'vue-router'
import { ApiError } from '../src/auth'
import { adminNavigation, useTechnicalAccess } from './access'

const localProvisionalUat = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
export const adminRoutes: RouteRecordRaw[] = [
  { path: '/admin', redirect: localProvisionalUat ? '/admin/exploratory-uat?module=overview' : '/admin/clinic-dashboard' },
  { path: '/admin/clinic-dashboard', name: 'admin-clinic-dashboard', component: localProvisionalUat ? () => import('../src/views/ExploratoryUatHub.vue') : () => import('../src/views/AdminClinicDashboard.vue'), meta: { requiresAuth: true, technicalPermission: 'patients.registration.read' } },
  { path: '/admin/patients', name: 'admin-patients', beforeEnter: localProvisionalUat ? () => ({ path: '/admin/exploratory-uat', query: { module: 'patients' } }) : undefined, component: localProvisionalUat ? () => import('../src/views/ExploratoryUatHub.vue') : () => import('../src/views/AdminPatients.vue'), meta: { requiresAuth: true, technicalPermission: 'patients.read' } },
  { path: '/admin/patients/:patientId/report', name: 'admin-patient-report', beforeEnter: localProvisionalUat ? to => ({ path: '/admin/exploratory-uat', query: { module: 'patients', patientId: String(to.params.patientId) } }) : undefined, component: localProvisionalUat ? () => import('../src/views/ExploratoryUatHub.vue') : () => import('../src/views/AdminPatientReport.vue'), meta: { requiresAuth: true, technicalPermission: 'patients.read' } },
  ...adminNavigation.map(item => ({ path: item.path, name: `admin-${item.path.split('/').pop()}`, component: item.path === '/admin/registrations' ? () => import('../src/views/AdminRegistrations.vue') : () => import('../task006/Admin.vue'), meta: { requiresAuth: true, technicalPermission: item.permission } })),
  { path: '/admin/denied', name: 'admin-denied', component: () => import('./Boundary.vue'), meta: { requiresAuth: true } },
  { path: '/admin/unavailable', name: 'admin-unavailable', component: () => import('./Boundary.vue'), meta: { requiresAuth: true } },
]

export async function technicalAdminGuard(to: RouteLocationNormalized) {
  const access = useTechnicalAccess()
  const legacyTarget = ({ '/preview/admin': '/admin/clinic-dashboard', '/preview/admin/layanan': '/admin/services' } as Record<string, string>)[to.path]
  if (!to.meta.technicalPermission && !legacyTarget) return true
  try { await access.refresh() }
  catch (error) {
    if (!to.meta.technicalPermission && !legacyTarget) return true
    if (error instanceof ApiError && error.status === 401) return { name: 'login', query: { redirect: to.fullPath, expired: '1' } }
    return { name: 'admin-unavailable', query: { retry: to.path } }
  }
  if (legacyTarget) {
    const permission = to.path === '/preview/admin' ? 'patients.registration.read' : 'services.read'
    return access.can(permission) ? legacyTarget : { name: 'admin-denied' }
  }
  return access.can(String(to.meta.technicalPermission)) ? true : { name: 'admin-denied' }
}
