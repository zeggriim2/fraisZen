/**
 * Statuts d'abonnement vus par l'admin. `null` (« Aucun abonnement ») est un état à part :
 * le compte n'a jamais souscrit, il ne doit pas être confondu avec « Inactif ».
 */
export type SubscriptionStatus = 'active' | 'canceled' | 'inactive' | 'past_due'

const LABELS: Record<SubscriptionStatus, string> = {
  active: 'Actif',
  canceled: 'Annulé',
  inactive: 'Inactif',
  past_due: 'En retard',
}

// Texte -700/-800 sur fond -50 (≥ 4,5:1) ; jamais de texte 400–600 (DESIGN.md).
const TONES: Record<SubscriptionStatus, string> = {
  active: 'bg-emerald-50 text-emerald-800',
  canceled: 'bg-red-50 text-red-700',
  inactive: 'bg-gray-100 text-gray-700',
  past_due: 'bg-amber-50 text-amber-800',
}

/** Statuts qu'un admin peut poser (`UpdateSubscriptionController`). */
export const EDITABLE_STATUSES: SubscriptionStatus[] = ['active', 'canceled', 'inactive']

/** Valeur du filtre de la liste pour les comptes sans abonnement (`GetUserListQueryHandler`). */
export const NO_SUBSCRIPTION_FILTER = 'none'

function isKnown(status: string | null): status is SubscriptionStatus {
  return status !== null && status in LABELS
}

export function statusLabel(status: string | null): string {
  if (status === null) return 'Aucun abonnement'
  return isKnown(status) ? LABELS[status] : status
}

export function statusTone(status: string | null): string {
  return isKnown(status) ? TONES[status] : 'bg-white text-gray-700 border border-gray-300'
}

export function isEditableStatus(status: string | null): status is SubscriptionStatus {
  return EDITABLE_STATUSES.includes(status as SubscriptionStatus)
}

/**
 * Le portail Stripe sert à gérer un abonnement en cours, y compris en échec de paiement
 * (`past_due`) : c'est là que l'abonné change de carte pour régulariser. Sans abonnement
 * en cours, on propose les offres.
 */
export function canManageSubscription(status: string | null | undefined): boolean {
  return status === 'active' || status === 'past_due'
}

/**
 * Carte « Découvrir les offres » du menu. `user` est `null` tant que le compte n'est pas chargé :
 * on ne montre rien, sinon un abonné verrait la carte à chaque ouverture de l'application.
 */
export function shouldPromoteOffers(user: { subscriptionStatus: string | null } | null): boolean {
  return user !== null && user.subscriptionStatus !== 'active'
}
