export type ErrorRedirect = '/login' | '/pricing'

// Vite sert l'application sous `base` (« /app/ » en production) : on compare des chemins sans elle.
function stripBase(pathname: string, base: string): string {
  return pathname.startsWith(base) ? `/${pathname.slice(base.length)}` : pathname
}

// Pages où un compte sans abonnement actif a sa place : les offres, et l'attente d'activation après un paiement.
const PAGES_WITHOUT_SUBSCRIPTION = ['/pricing', '/checkout/success']

/**
 * Page vers laquelle recharger l'application après une erreur API, ou `null` pour rester sur place.
 * Un 401 se juge sur la requête : celui de `/auth/login` signale des identifiants refusés, et le
 * formulaire doit afficher l'erreur. Tout autre 401 signale une session expirée.
 */
export function redirectForError(
  status: number | undefined,
  requestUrl: string | undefined,
  pathname: string,
  base: string,
): ErrorRedirect | null {
  if (status === 401) return requestUrl === '/auth/login' ? null : '/login'
  if (status === 402) return PAGES_WITHOUT_SUBSCRIPTION.includes(stripBase(pathname, base)) ? null : '/pricing'
  return null
}
