import { test } from 'node:test'
import assert from 'node:assert/strict'
import { acceptsReceipt } from '../src/utils/receipt.ts'

test('péage et parking acceptent un justificatif', () => {
  assert.equal(acceptsReceipt({ type: 'toll' }), true)
  assert.equal(acceptsReceipt({ type: 'parking' }), true)
})

test('un repas sur facture accepte un justificatif, pas un repas au forfait', () => {
  assert.equal(acceptsReceipt({ type: 'meal', withoutReceipt: false }), true)
  assert.equal(acceptsReceipt({ type: 'meal', withoutReceipt: true }), false)
})

test('trajet et télétravail ne prennent pas de justificatif', () => {
  assert.equal(acceptsReceipt({ type: 'travel' }), false)
  assert.equal(acceptsReceipt({ type: 'remote_work' }), false)
})
