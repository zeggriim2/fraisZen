import { test } from 'node:test'
import assert from 'node:assert/strict'
import { waitForActivation } from '../src/utils/waitForActivation.ts'

const FAST = { intervalMs: 5, timeoutMs: 60 }

// Rejoue des statuts successifs ; le dernier est répété.
function statuses(...values: (string | null | Error)[]) {
  let calls = 0
  return {
    calls: () => calls,
    read: async () => {
      const value = values[Math.min(calls++, values.length - 1)]
      if (value instanceof Error) throw value
      return value
    },
  }
}

test('compte déjà actif : une seule lecture', async () => {
  const account = statuses('active')
  assert.equal(await waitForActivation(account.read, FAST), 'active')
  assert.equal(account.calls(), 1)
})

test('webhook en retard : relit jusqu’au statut actif', async () => {
  const account = statuses(null, 'canceled', 'active')
  assert.equal(await waitForActivation(account.read, FAST), 'active')
  assert.equal(account.calls(), 3)
})

test('une lecture en erreur n’interrompt pas l’attente', async () => {
  const account = statuses(new Error('500'), 'active')
  assert.equal(await waitForActivation(account.read, FAST), 'active')
})

test('jamais activé : s’arrête au délai maximal', async () => {
  const account = statuses(null)
  assert.equal(await waitForActivation(account.read, FAST), 'timeout')
  assert.ok(account.calls() > 1)
})

test('API qui ne répond pas : le délai maximal tient quand même', async () => {
  assert.equal(await waitForActivation(() => new Promise(() => {}), FAST), 'timeout')
})

test('page quittée : plus aucune lecture', async () => {
  const account = statuses(null)
  const leave = new AbortController()
  const result = waitForActivation(account.read, { ...FAST, signal: leave.signal })
  leave.abort()
  assert.equal(await result, 'aborted')
  const calls = account.calls()
  await new Promise(resolve => setTimeout(resolve, 20))
  assert.equal(account.calls(), calls)
})
