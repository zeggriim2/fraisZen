import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'
import { decideNavigation } from './guard'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/login', component: () => import('@/views/LoginView.vue'), meta: { public: true, title: 'Connexion' } },
    { path: '/register', component: () => import('@/views/RegisterView.vue'), meta: { public: true, title: 'Créer un compte' } },
    { path: '/forgot-password', component: () => import('@/views/ForgotPasswordView.vue'), meta: { public: true, title: 'Mot de passe oublié' } },
    { path: '/reset-password', component: () => import('@/views/ResetPasswordView.vue'), meta: { public: true, title: 'Nouveau mot de passe' } },
    { path: '/pricing', component: () => import('@/views/PricingView.vue'), meta: { anonymous: true, title: 'Offres' } },
    // URL de retour de Stripe (`CheckoutController`).
    { path: '/checkout/success', component: () => import('@/views/CheckoutSuccessView.vue'), meta: { bare: true, title: 'Activation de l’abonnement' } },
    { path: '/settings', component: () => import('@/views/SettingsView.vue'), meta: { title: 'Paramètres' } },
    // Pas de `redirect` : vue-router le résoudrait avant les gardes. La garde décide pour `/`.
    { path: '/', component: { render: () => null } },
    { path: '/calendar', component: () => import('@/views/CalendarView.vue'), meta: { title: 'Calendrier' } },
    { path: '/summary', component: () => import('@/views/SummaryView.vue'), meta: { title: 'Récapitulatif' } },
    { path: '/receipts', component: () => import('@/views/ReceiptVaultView.vue'), meta: { title: 'Justificatifs' } },
    { path: '/trips', component: () => import('@/views/TripDetailView.vue'), meta: { title: 'Gestion des trajets' } },
    { path: '/persons', component: () => import('@/views/PersonsView.vue'), meta: { title: 'Personnes' } },
    { path: '/admin', redirect: '/admin/dashboard', meta: { admin: true } },
    { path: '/admin/dashboard', component: () => import('@/views/admin/AdminDashboardView.vue'), meta: { admin: true, title: 'Administration · Tableau de bord' } },
    { path: '/admin/users', component: () => import('@/views/admin/AdminUsersView.vue'), meta: { admin: true, title: 'Administration · Utilisateurs' } },
    { path: '/admin/users/:id', component: () => import('@/views/admin/AdminUserDetailView.vue'), meta: { admin: true, title: 'Administration · Fiche utilisateur' } },
    { path: '/admin/fiscal-config', component: () => import('@/views/admin/AdminFiscalConfigView.vue'), meta: { admin: true, title: 'Administration · Config fiscale' } },
    { path: '/admin/bareme-kilometrique', component: () => import('@/views/admin/AdminBaremeKilometriqueView.vue'), meta: { admin: true, title: 'Administration · Barèmes km' } },
  ],
})

router.beforeEach(async to => {
  const token = localStorage.getItem('jwt_token') ?? sessionStorage.getItem('jwt_token')
  const decision = decideNavigation(to.path, to.meta, !!token)
  if (decision.kind === 'external') {
    window.location.assign(decision.href)
    return false
  }
  if (decision.kind === 'route') return decision.path

  if (token) {
    const authStore = useAuthStore()
    if (!authStore.user) await authStore.fetchMe()

    if (to.meta.admin && !authStore.user?.roles.includes('ROLE_ADMIN')) return '/calendar'
  }
})

// Titre d'onglet propre à chaque page (WCAG 2.4.2).
router.afterEach(to => {
  const title = to.meta.title as string | undefined
  document.title = title ? `${title} · FraisZen` : 'FraisZen'
})

export default router
