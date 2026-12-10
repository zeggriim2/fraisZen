// Crée un fichier vide pour chaque capture citée par le guide et absente de docs/public/captures/.
// Sert aux builds sans vraies captures (CI des PR, `docker build` local) : Vite exige seulement que
// l'image existe. Ne remplace jamais un fichier existant. Ne JAMAIS l'utiliser pour une image de prod.
import { existsSync, mkdirSync, writeFileSync } from 'node:fs'
import { join } from 'node:path'
import { fileURLToPath } from 'node:url'
import { loadGuidePages } from './check-captures.ts'

const CAPTURE_REF = /\/captures\/([A-Za-z0-9._-]+\.png)/g

export function referencedCaptures(pages: Record<string, string>): string[] {
  const names = new Set<string>()
  for (const content of Object.values(pages)) {
    for (const m of content.matchAll(CAPTURE_REF)) names.add(m[1])
  }
  return [...names].sort()
}

function main(): void {
  const root = fileURLToPath(new URL('..', import.meta.url))
  const dir = join(root, 'public', 'captures')
  mkdirSync(dir, { recursive: true })
  const created: string[] = []
  for (const name of referencedCaptures(loadGuidePages(root))) {
    const file = join(dir, name)
    if (existsSync(file)) continue
    writeFileSync(file, '')
    created.push(name)
  }
  console.log(`${created.length} capture(s) factice(s) créée(s) dans public/captures/.`)
}

if (process.argv[1] === fileURLToPath(import.meta.url)) main()
