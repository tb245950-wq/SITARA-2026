import { createRouter, createWebHistory, createMemoryHistory, type RouteLocationNormalized } from 'vue-router'
import { useAuth } from './auth'
import Login from './views/Login.vue'
import Home from './views/Home.vue'
export function safeRedirect(value: unknown): string {
  return typeof value === 'string' && value.startsWith('/') && !value.startsWith('//') && !value.includes('\\') && value !== '/login' ? value : '/'
}
export function sessionHome(): string {
  const workspace = useAuth().user?.demo_workspace
  return import.meta.env.DEV && ['admin', 'tka', 'psychologist'].includes(workspace ?? '') ? `/preview/${workspace}` : '/'
}
export async function authGuard(to: RouteLocationNormalized) {
  const auth = useAuth()
  try { await auth.restore() }
  catch { return !to.meta.requiresAuth ? true : { name: 'login', query: { redirect: to.fullPath, unavailable: '1' } } }
  if (to.meta.requiresAuth && !auth.user) return { name: 'login', query: { redirect: to.fullPath } }
  if (to.name === 'login' && auth.user) return to.query.redirect && to.query.redirect !== '/' ? safeRedirect(to.query.redirect) : sessionHome()
  return true
}
export const router = createRouter({ history: typeof window === 'undefined' ? createMemoryHistory() : createWebHistory(), routes: [
  { path: '/login', name: 'login', component: Login },
  { path: '/forgot-password', name: 'forgot-password', component: () => import('./views/ForgotPassword.vue') },
  { path: '/reset-password', name: 'reset-password', component: () => import('./views/ResetPassword.vue') },
  { path: '/support', name: 'support', component: () => import('./views/Support.vue') },
  { path: '/', name: 'home', component: Home, meta: { requiresAuth: true } },
  ...(import.meta.env.DEV ? [{ path: '/preview/:workspace(admin|psychologist|tka)', name: 'workspace-preview', component: () => import('./views/WorkspacePreview.vue'), meta: { requiresAuth: true } }] : []),
  { path: '/:pathMatch(.*)*', redirect: '/' },
] })
router.beforeEach(authGuard)
