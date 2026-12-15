import { test } from 'node:test'
import assert from 'node:assert/strict'
import { redirectForError } from '../src/api/errorRedirect.ts'

// « / » en développement, « /app/ » dans le build de production.
for (const base of ['/', '/app/']) {
  test(`402 sur la page tarifs : on y reste (base ${base})`, () => {
    assert.equal(redirectForError(402, '/persons', `${base}pricing`, base), null)
  })

  test(`402 pendant l’attente d’activation : on y reste (base ${base})`, () => {
    assert.equal(redirectForError(402, '/persons', `${base}checkout/success`, base), null)
  })

  test(`402 ailleurs : vers les tarifs (base ${base})`, () => {
    assert.equal(redirectForError(402, '/persons', `${base}calendar`, base), '/pricing')
  })

  test(`mauvais mot de passe : pas de rechargement (base ${base})`, () => {
    assert.equal(redirectForError(401, '/auth/login', `${base}login`, base), null)
  })

  test(`jeton expiré sur /login : retour à un formulaire propre (base ${base})`, () => {
    assert.equal(redirectForError(401, '/auth/me', `${base}login`, base), '/login')
  })

  test(`session expirée ailleurs : vers /login (base ${base})`, () => {
    assert.equal(redirectForError(401, '/expenses', `${base}summary`, base), '/login')
  })
}

test('URL tapée sans la base : reconnue aussi', () => {
  assert.equal(redirectForError(402, '/persons', '/pricing', '/app/'), null)
})

test('autres erreurs et panne réseau : aucune redirection', () => {
  assert.equal(redirectForError(500, '/persons', '/app/calendar', '/app/'), null)
  assert.equal(redirectForError(undefined, '/persons', '/app/calendar', '/app/'), null)
})
