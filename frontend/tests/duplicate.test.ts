import { test } from 'node:test'
import assert from 'node:assert/strict'
import { duplicateDraft } from '../src/utils/duplicate.ts'

test('« Dupliquer » prépare le nouveau frais à la date du frais copié, pas à la date du jour', () => {
  const source = { id: 'e1', type: 'toll' as const, date: '2025-03-14' }

  const draft = duplicateDraft(source)

  assert.equal(draft.date, '2025-03-14')
  assert.equal(draft.prefill, source)
})
