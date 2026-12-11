import { test } from 'node:test'
import assert from 'node:assert/strict'
import { fileURLToPath } from 'node:url'
import { captures } from '../captures/captures.config.ts'
import { findMissingCaptures, loadGuidePages } from '../scripts/check-captures.ts'

// Test pur : aucune image nécessaire, on compare les références du guide
// aux fichiers que captures.config.ts produira (id × format).
test('chaque capture citée par le guide est produite par captures.config.ts', () => {
  const root = fileURLToPath(new URL('..', import.meta.url))
  const produced = new Set(
    captures.flatMap((spec) => (spec.formats ?? ['desktop', 'mobile']).map((format) => `${spec.id}-${format}.png`)),
  )
  const pages = loadGuidePages(root)
  assert.ok(Object.keys(pages).length > 1, 'aucune page du guide trouvée')
  assert.deepEqual(findMissingCaptures(pages, produced), [])
})
