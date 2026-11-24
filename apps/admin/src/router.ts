import { createRouter, createWebHistory } from 'vue-router'
import { useSessionStore } from './stores/session'

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/login', name: 'login', component: () => import('./pages/LoginPage.vue'), meta: { public: true } },
    {
      path: '/',
      component: () => import('./layouts/MainLayout.vue'),
      children: [
        { path: '', name: 'overview', component: () => import('./pages/OverviewPage.vue') },
        { path: 'accounts', name: 'accounts', component: () => import('./pages/AccountsPage.vue') },
        { path: 'accounts/:id', name: 'account', component: () => import('./pages/AccountPage.vue') },
        { path: 'projects', name: 'projects', component: () => import('./pages/ProjectsPage.vue') },
        { path: 'projects/:id', name: 'project', component: () => import('./pages/ProjectPage.vue') },
        { path: 'audit', name: 'audit', component: () => import('./pages/AuditPage.vue') },
      ],
    },
    {
      path: '/:rest(.*)*',
      name: 'not-found',
      component: () => import('./pages/NotFoundPage.vue'),
      meta: { public: true },
    },
  ],
})

// every page but sign in needs an admin session; the server is the one that refuses, this only saves a round trip
router.beforeEach(async (to) => {
  if (to.meta.public) return true
  const session = useSessionStore()
  await session.load().catch(() => {})
  if (!session.signedIn) return { name: 'login', query: to.fullPath === '/' ? {} : { next: to.fullPath } }
  return true
})
