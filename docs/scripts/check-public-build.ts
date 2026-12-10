import { readdirSync, readFileSync, existsSync } from 'node:fs'
import { join, relative, sep } from 'node:path'
import { fileURLToPath } from 'node:url'

// Liste blanche : seuls ces chemins (relatifs à la racine du build) peuvent
// figurer dans le site public. Ne jamais y ajouter un `.html` hors `guide/`.
const ALLOWED_PATHS: RegExp[] = [
  /^index\.html$/,
  /^404\.html$/,
  /^guide\/[a-z0-9-]+\.html$/,
  /^assets\//,
  /^captures\/[a-z0-9-]+-(desktop|mobile)\.png$/,
  /^sitemap\.xml$/,
  /^hashmap\.json$/,
  /^vp-icons\.css$/,
  // Fichiers de docs/public/ (logo, favicon).
  /^(favicon|logo)\.(svg|png|ico)$/,
]

const ALLOWED_SITEMAP_URL = /^https:\/\/fraiszen\.zeggriim\.fr\/aide\/(guide\/[a-z0-9-]+)?$/

export function findForbiddenPaths(relativePaths: string[]): string[] {
  return relativePaths.filter((path) => !ALLOWED_PATHS.some((re) => re.test(path)))
}

export function findForbiddenSitemapUrls(sitemapXml: string): string[] {
  const urls = [...sitemapXml.matchAll(/<loc>([^<]*)<\/loc>/g)].map((m) => m[1].trim())
  return urls.filter((url) => !ALLOWED_SITEMAP_URL.test(url))
}

function listFiles(dir: string): string[] {
  return readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
    const full = join(dir, entry.name)
    return entry.isDirectory() ? listFiles(full) : [full]
  })
}

function main(distDir: string): number {
  if (!existsSync(distDir)) {
    console.error(`Dossier introuvable : ${distDir}`)
    return 1
  }
  const paths = listFiles(distDir).map((file) => relative(distDir, file).split(sep).join('/'))
  const sitemapFile = join(distDir, 'sitemap.xml')
  if (!existsSync(sitemapFile)) {
    console.error('sitemap.xml introuvable : impossible de vérifier les URLs publiées.')
    return 1
  }
  const sitemap = readFileSync(sitemapFile, 'utf8')

  const badPaths = findForbiddenPaths(paths)
  const badUrls = findForbiddenSitemapUrls(sitemap)
  for (const path of badPaths) console.error(`Fichier interdit en mode public : ${path}`)
  for (const url of badUrls) console.error(`URL interdite dans le sitemap : ${url}`)

  if (badPaths.length > 0 || badUrls.length > 0) return 1
  console.log(`Build public conforme (${paths.length} fichiers).`)
  return 0
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  const dir = process.argv[2]
  if (!dir) {
    console.error('Usage : node scripts/check-public-build.ts <dossier-de-build>')
    process.exit(1)
  }
  process.exit(main(dir))
}
