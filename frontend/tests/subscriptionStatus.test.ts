import { test } from 'node:test'
import assert from 'node:assert/strict'
import { canManageSubscription, shouldPromoteOffers } from '../src/utils/subscriptionStatus.ts'

test('un abonné actif gère son abonnement dans le portail Stripe', () => {
  assert.equal(canManageSubscription('active'), true)
})

test('un abonné en échec de paiement garde l’accès au portail pour régulariser', () => {
  assert.equal(canManageSubscription('past_due'), true)
})

test('sans abonnement en cours, pas de portail : on propose les offres', () => {
  for (const status of ['canceled', 'inactive', null, undefined]) {
    assert.equal(canManageSubscription(status), false, String(status))
  }
})

test('compte pas encore chargé : pas de carte des offres', () => {
  assert.equal(shouldPromoteOffers(null), false)
})

test('abonné : pas de carte des offres', () => {
  assert.equal(shouldPromoteOffers({ subscriptionStatus: 'active' }), false)
})

test('sans abonnement actif : carte des offres affichée', () => {
  for (const status of [null, 'canceled', 'inactive', 'past_due']) {
    assert.equal(shouldPromoteOffers({ subscriptionStatus: status }), true, String(status))
  }
})
