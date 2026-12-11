import { createRouter, createWebHistory } from 'vue-router'
import { useSessionStore } from '@/stores/session'

const routes = [
  { path: '/', name: 'catalog', component: () => import('@/views/CatalogView.vue') },
  {
    path: '/lotes/:id(\\d+)',
    name: 'auction',
    component: () => import('@/views/AuctionView.vue'),
  },
  {
    path: '/publicar',
    name: 'create',
    component: () => import('@/views/CreateAuctionView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/ingresar',
    name: 'login',
    component: () => import('@/views/AuthView.vue'),
    props: { mode: 'login' },
    meta: { guestOnly: true },
  },
  {
    path: '/crear-cuenta',
    name: 'register',
    component: () => import('@/views/AuthView.vue'),
    props: { mode: 'register' },
    meta: { guestOnly: true },
  },
  { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('@/views/NotFoundView.vue') },
]

export const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: (to, from, saved) => saved ?? (to.path !== from.path ? { top: 0 } : undefined),
})

router.beforeEach((to) => {
  const session = useSessionStore()

  if (to.meta.requiresAuth && !session.isLoggedIn) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (to.meta.guestOnly && session.isLoggedIn) {
    return { name: 'catalog' }
  }
})
