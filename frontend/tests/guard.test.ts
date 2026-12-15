import { test } from 'node:test'
import assert from 'node:assert/strict'
import { decideNavigation, showsAppShell } from '../src/router/guard.ts'

test('anonyme sur / : vers le guide', () => {
  assert.deepEqual(decideNavigation('/', {}, false), { kind: 'external', href: '/aide/' })
})

test('connecté sur / : vers le calendrier', () => {
  assert.deepEqual(decideNavigation('/', {}, true), { kind: 'route', path: '/calendar' })
})

test('/pricing accessible sans compte', () => {
  assert.deepEqual(decideNavigation('/pricing', { anonymous: true }, false), { kind: 'allow' })
})

test('page privée sans jeton : vers /login', () => {
  assert.deepEqual(decideNavigation('/summary', {}, false), { kind: 'route', path: '/login' })
})

test('page publique sans jeton : autorisée', () => {
  assert.deepEqual(decideNavigation('/login', { public: true }, false), { kind: 'allow' })
})

test('page privée avec jeton : autorisée', () => {
  assert.deepEqual(decideNavigation('/summary', {}, true), { kind: 'allow' })
})

test('showsAppShell', () => {
  assert.equal(showsAppShell({ anonymous: true }, true, true), true)
  assert.equal(showsAppShell({ anonymous: true }, false, true), false)
  assert.equal(showsAppShell({ public: true }, true, true), false)
  assert.equal(showsAppShell({}, true, true), true)
})

test('première navigation en cours : menu seulement si connecté', () => {
  assert.equal(showsAppShell({}, false, false), false)
  assert.equal(showsAppShell({}, true, false), true)
})

test('retour de paiement : réservé aux connectés, sans le menu qui mène aux offres', () => {
  assert.deepEqual(decideNavigation('/checkout/success', { bare: true }, false), { kind: 'route', path: '/login' })
  assert.deepEqual(decideNavigation('/checkout/success', { bare: true }, true), { kind: 'allow' })
  assert.equal(showsAppShell({ bare: true }, true, true), false)
})
