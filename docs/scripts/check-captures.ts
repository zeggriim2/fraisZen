import { existsSync, readdirSync, readFileSync } from 'node:fs'
import { join, relative, sep } from 'node:path'
import { fileURLToPath } from 'node:url'

const CAPTURE_REF = /\/captures\/[A-Za-z0-9._-]+\.png/g

/**
 * Renvoie `"<page> → /captures/<fichier>"` pour chaque image citée dans une
 * page du guide mais absente des fichiers produits.
 */
export function findMissingCaptures(pages: Record<string, string>, produced: Set<string>): string[] {
  const missing: string[] = []
  for (const [page, content] of Object.entries(pages)) {
    for (const ref of new Set(content.match(CAPTURE_REF) ?? [])) {
      if (!produced.has(ref.slice('/captures/'.length))) missing.push(`${page} → ${ref}`)
    }
  }
  return missing
}

function listMarkdown(dir: string): string[] {
  return readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
    const full = join(dir, entry.name)
    if (entry.isDirectory()) return listMarkdown(full)
    return entry.name.endsWith('.md') ? [full] : []
  })
}

/** Pages du guide (index.md + guide/**) : chemin relatif → contenu. */
export function loadGuidePages(root: string): Record<string, string> {
  const files = [join(root, 'index.md'), ...listMarkdown(join(root, 'guide'))].filter(existsSync)
  const pages: Record<string, string> = {}
  for (const file of files) {
    pages[relative(root, file).split(sep).join('/')] = readFileSync(file, 'utf8')
  }
  return pages
}

function main(): number {
  const root = fileURLToPath(new URL('..', import.meta.url))
  const pages = loadGuidePages(root)
  const capturesDir = join(root, 'public', 'captures')
  const produced = new Set(existsSync(capturesDir) ? readdirSync(capturesDir) : [])
  const missing = findMissingCaptures(pages, produced)
  if (missing.length > 0) {
    console.error('Captures manquantes :')
    for (const line of missing) console.error(`  ${line}`)
    return 1
  }
  console.log('Toutes les captures citées sont présentes.')
  return 0
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  process.exit(main())
}
