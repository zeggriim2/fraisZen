import { test } from 'node:test'
import assert from 'node:assert/strict'
import {
  paintRange,
  predictSkips,
  rangeDates,
  toggleDay,
  yearsOf,
} from '../src/utils/dayCopy.ts'

const SRC = '2026-03-02'

test('paintRange ajoute les jours ouvrés de la plage sans la source', () => {
  const result = paintRange(new Set(), '2026-03-02', '2026-03-13', SRC, {})
  assert.equal(result.size, 9)
  assert.ok(!result.has('2026-03-02'))
  assert.ok(!result.has('2026-03-07'))
  assert.ok(!result.has('2026-03-08'))
  assert.ok(result.has('2026-03-03'))
  assert.ok(result.has('2026-03-13'))
})

test('plage inversée', () => {
  const a = paintRange(new Set(), '2026-03-02', '2026-03-13', SRC, {})
  const b = paintRange(new Set(), '2026-03-13', '2026-03-02', SRC, {})
  assert.deepEqual([...b].sort(), [...a].sort())
})

test('paintRange exclut les jours fériés', () => {
  const result = paintRange(new Set(), '2026-04-27', '2026-05-01', SRC, { '2026-05-01': '1er mai' })
  assert.deepEqual([...result].sort(), ['2026-04-27', '2026-04-28', '2026-04-29', '2026-04-30'])
})

test('paintRange conserve la sélection existante', () => {
  const result = paintRange(new Set(['2026-03-07']), '2026-03-03', '2026-03-04', SRC, {})
  assert.deepEqual([...result].sort(), ['2026-03-03', '2026-03-04', '2026-03-07'])
})

test('rangeDates traverse les changements de mois', () => {
  assert.deepEqual(rangeDates('2026-02-27', '2026-03-02'), [
    '2026-02-27', '2026-02-28', '2026-03-01', '2026-03-02',
  ])
})

test('clic sur un samedi', () => {
  const on = toggleDay(new Set(), '2026-03-07', SRC)
  assert.ok(on.has('2026-03-07'))
  const off = toggleDay(on, '2026-03-07', SRC)
  assert.ok(!off.has('2026-03-07'))
  assert.equal(toggleDay(new Set(), SRC, SRC).size, 0)
})

test('toggleDay ne mute pas la sélection reçue', () => {
  const selected = new Set<string>()
  toggleDay(selected, '2026-03-03', SRC)
  assert.equal(selected.size, 0)
})

test('predictSkips : même type', () => {
  assert.deepEqual(predictSkips(['travel', 'meal'], ['meal']), [{ type: 'meal', reason: 'same_type' }])
})

test('predictSkips : trajet source vs télétravail cible', () => {
  assert.deepEqual(predictSkips(['travel', 'meal'], ['remote_work']), [
    { type: 'travel', reason: 'remote_work_conflict' },
    { type: 'meal', reason: 'remote_work_conflict' },
  ])
})

test('predictSkips : télétravail source vs trajet cible', () => {
  assert.deepEqual(predictSkips(['remote_work', 'toll'], ['travel']), [
    { type: 'remote_work', reason: 'remote_work_conflict' },
    { type: 'toll', reason: 'remote_work_conflict' },
  ])
})

test('predictSkips : péage et repas vs télétravail, aucun conflit', () => {
  assert.deepEqual(predictSkips(['toll', 'meal'], ['remote_work']), [])
})

test('predictSkips : une entrée par frais source', () => {
  assert.deepEqual(predictSkips(['meal', 'meal'], ['meal']), [
    { type: 'meal', reason: 'same_type' },
    { type: 'meal', reason: 'same_type' },
  ])
  assert.deepEqual(predictSkips(['toll', 'toll'], []), [])
})

test('rangeDates traverse le passage à l\'heure d\'été', () => {
  assert.deepEqual(rangeDates('2026-03-28', '2026-03-30'), ['2026-03-28', '2026-03-29', '2026-03-30'])
})

test('fériés de deux années', () => {
  assert.deepEqual(yearsOf(['2025-12-29', '2026-01-05', '2026-01-06']), [2025, 2026])
})
