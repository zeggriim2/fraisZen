import { test } from 'node:test'
import assert from 'node:assert/strict'
import { safeRedirect } from '../src/utils/safeRedirect.ts'

test('safeRedirect accepte un chemin interne', () => {
  assert.equal(safeRedirect('/pricing'), '/pricing')
})

test('safeRedirect refuse les redirections externes ou invalides', () => {
  assert.equal(safeRedirect('//evil.com'), '/')
  assert.equal(safeRedirect('https://evil.com'), '/')
  assert.equal(safeRedirect('/\\evil.com'), '/')
  assert.equal(safeRedirect(undefined), '/')
  assert.equal(safeRedirect(['/a']), '/')
})

test('safeRedirect utilise le repli fourni', () => {
  assert.equal(safeRedirect('//x', '/calendar'), '/calendar')
})
