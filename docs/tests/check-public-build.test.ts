import { test } from 'node:test'
import assert from 'node:assert/strict'
import { findForbiddenContent, findForbiddenPaths, findForbiddenSitemapUrls } from '../scripts/check-public-build.ts'

test('accepte les fichiers attendus du mode public', () => {
  assert.deepEqual(
    findForbiddenPaths([
      'index.html',
      '404.html',
      'guide/demarrer.html',
      'assets/app.123.js',
      'captures/calendrier-desktop.png',
      'sitemap.xml',
    ]),
    [],
  )
})

test('refuse les pages hors du guide, dans l\'ordre', () => {
  assert.deepEqual(
    findForbiddenPaths([
      'dev/architecture.html',
      'notes.html',
      'superpowers/specs/x.html',
      'guide/sous/dossier.html',
    ]),
    ['dev/architecture.html', 'notes.html', 'superpowers/specs/x.html', 'guide/sous/dossier.html'],
  )
})

test('accepte un sitemap limité à l\'accueil et au guide', () => {
  assert.deepEqual(
    findForbiddenSitemapUrls(
      '<urlset><url><loc>https://fraiszen.zeggriim.fr/aide/</loc></url><url><loc>https://fraiszen.zeggriim.fr/aide/guide/demarrer</loc></url></urlset>',
    ),
    [],
  )
})

test('refuse une URL de dev dans le sitemap', () => {
  assert.deepEqual(
    findForbiddenSitemapUrls(
      '<urlset><url><loc>https://fraiszen.zeggriim.fr/aide/</loc></url><url><loc>https://fraiszen.zeggriim.fr/aide/dev/api</loc></url></urlset>',
    ),
    ['https://fraiszen.zeggriim.fr/aide/dev/api'],
  )
})

test('signale un lien /dev/ embarqué dans une page publique', () => {
  assert.deepEqual(
    findForbiddenContent({ 'guide/a.html': '<script>{"link":"/dev/api"}</script>', 'index.html': '<p>ok</p>' }),
    ['guide/a.html'],
  )
})

test('signale une référence à superpowers/ dans un fichier JS', () => {
  assert.deepEqual(findForbiddenContent({ 'assets/app.js': 'x="superpowers/specs/a"' }), ['assets/app.js'])
})

test('ne signale pas un fichier propre ni un binaire', () => {
  assert.deepEqual(
    findForbiddenContent({ 'guide/demarrer.html': '<a href="/aide/guide/saisir-ses-frais">x</a>', 'logo.svg': '/dev/' }),
    [],
  )
})
