import { test } from 'node:test'
import assert from 'node:assert/strict'
import { findMissingCaptures } from '../scripts/check-captures.ts'

test('accepte une capture présente', () => {
  assert.deepEqual(
    findMissingCaptures(
      { 'guide/demarrer.md': '![x](/captures/calendrier-desktop.png)' },
      new Set(['calendrier-desktop.png']),
    ),
    [],
  )
})

test('signale une capture absente', () => {
  assert.deepEqual(
    findMissingCaptures({ 'guide/demarrer.md': '![x](/captures/inconnue-mobile.png)' }, new Set()),
    ['guide/demarrer.md → /captures/inconnue-mobile.png'],
  )
})

test('ignore les images hors /captures/', () => {
  assert.deepEqual(findMissingCaptures({ 'index.md': '![logo](/logo.svg)' }, new Set()), [])
})
