import { createRouter, createWebHistory, createMemoryHistory, type RouteLocationNormalized } from 'vue-router'
import { useAuth } from './auth'
import Login from './views/Login.vue'
import Home from './views/Home.vue'
export function safeRedirect(value: unknown): string {
  return typeof value === 'string' && value.startsWith('/') && !value.startsWith('//') && !value.includes('\\') && value !== '/login' ? value : '/'
}
export async function authGuard(to: RouteLocationNormalized) {
  const auth = useAuth()
  try { await auth.restore() }
  catch { return to.name === 'login' ? true : { name: 'login', query: { redirect: to.fullPath, unavailable: '1' } } }
  if (to.meta.requiresAuth && !auth.user) return { name: 'login', query: { redirect: to.fullPath } }
  if (to.name === 'login' && auth.user) return safeRedirect(to.query.redirect)
  return true
}
export const router = createRouter({ history: typeof window === 'undefined' ? createMemoryHistory() : createWebHistory(), routes: [
  { path: '/login', name: 'login', component: Login },
  { path: '/', name: 'home', component: Home, meta: { requiresAuth: true } },
  ...(import.meta.env.DEV ? [{ path: '/preview/:workspace(admin|psychologist|tka)', name: 'workspace-preview', component: () => import('./views/WorkspacePreview.vue'), meta: { requiresAuth: true } }] : []),
  { path: '/:pathMatch(.*)*', redirect: '/' },
] })
router.beforeEach(authGuard)
