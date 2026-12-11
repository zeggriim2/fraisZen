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

test('safeRedirect refuse les caractères de contrôle et les séparateurs encodés', () => {
  assert.equal(safeRedirect('/\t/evil.com'), '/')
  assert.equal(safeRedirect('/%2F%2Fevil.com'), '/')
  assert.equal(safeRedirect('/%5cevil.com'), '/')
})

test('safeRedirect conserve une query légitime', () => {
  assert.equal(safeRedirect('/pricing?x=1'), '/pricing?x=1')
})
