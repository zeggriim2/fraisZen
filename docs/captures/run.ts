// Prend les captures du guide : `node captures/run.ts --base-url=<url>`.
// Prérequis : pile Docker lancée, fixtures chargées (`task fixtures`), frontend servi
// (par défaut le serveur Vite sur http://localhost:5173).
import { mkdirSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'
import { chromium, type Browser, type BrowserContext, type Page } from 'playwright'
import { captures, type CaptureAction, type CaptureFormat, type CaptureSpec } from './captures.config.ts'

const here = dirname(fileURLToPath(import.meta.url))
const outDir = join(here, '..', 'public', 'captures')

const EMAIL = 'alice@example.com'
const PASSWORD = 'Test1234!' // mot de passe des fixtures (CLAUDE.md)
// Horloge figée : 14 mars 2025, 10 h à Paris (CET, UTC+1).
const FIXED_TIME = new Date('2025-03-14T10:00:00+01:00')

const VIEWPORTS: Record<CaptureFormat, Parameters<Browser['newContext']>[0]> = {
  desktop: { viewport: { width: 1280, height: 800 } },
  mobile: { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true },
}

// Neutralise les animations et transitions résiduelles : captures reproductibles.
const NO_MOTION_CSS = `*, *::before, *::after {
  animation: none !important; transition: none !important; caret-color: transparent !important;
  scroll-behavior: auto !important;
}
/* Le flou d'arrière-plan des barres fixes se rastérise avec un bruit de ±3 niveaux d'une exécution à l'autre. */
.app-header, .app-sidebar, .app-header * { backdrop-filter: none !important; -webkit-backdrop-filter: none !important; }`

function parseBaseUrl(argv: string[]): string {
  const arg = argv.find((a) => a.startsWith('--base-url='))
  return (arg ? arg.slice('--base-url='.length) : 'http://localhost:5173').replace(/\/+$/, '')
}

async function login(baseUrl: string): Promise<string> {
  const res = await fetch(`${baseUrl}/api/auth/login`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email: EMAIL, password: PASSWORD }),
  })
  if (!res.ok) throw new Error(`connexion impossible (HTTP ${res.status})`)
  const { token } = (await res.json()) as { token?: string }
  if (!token) throw new Error('connexion impossible : pas de jeton dans la réponse')
  return token
}

async function newContext(browser: Browser, format: CaptureFormat, token: string | null): Promise<BrowserContext> {
  const context = await browser.newContext({
    ...VIEWPORTS[format],
    deviceScaleFactor: 1,
    colorScheme: 'light',
    reducedMotion: 'reduce',
    locale: 'fr-FR',
    timezoneId: 'Europe/Paris',
  })
  // `setFixedTime` fige Date.now() / new Date() sans geler les minuteurs : les toasts,
  // les transitions et les requêtes de l'application continuent de fonctionner.
  await context.clock.setFixedTime(FIXED_TIME)
  await context.addInitScript(
    ({ jwt }) => {
      localStorage.setItem('fraiszen-theme', 'light')
      if (jwt) localStorage.setItem('jwt_token', jwt)
    },
    { jwt: token },
  )
  return context
}

/**
 * Contourne une course de l'application : le calendrier charge les frais une première fois avant
 * de connaître la personne active (liste de toutes les personnes), puis une seconde fois pour elle.
 * Si la première réponse arrive en dernier, elle écrase la bonne. On retient donc la requête
 * ciblée tant que la requête sans personne n'est pas terminée : la bonne réponse arrive toujours la dernière.
 */
async function serializeExpenseLists(page: Page): Promise<void> {
  const unscoped: Promise<void>[] = []
  await page.route('**/api/expenses?*', async (route) => {
    if (new URL(route.request().url()).searchParams.has('personId')) {
      await Promise.all(unscoped)
      await route.continue()
      return
    }
    const done = route.fetch().then((response) => route.fulfill({ response }))
    unscoped.push(done)
    await done
  })
}

async function settle(page: Page): Promise<void> {
  await page.waitForLoadState('networkidle')
  await page.evaluate(() => document.fonts.ready)
  await page.getByText(/Chargement/).first().waitFor({ state: 'hidden', timeout: 5000 }).catch(() => {})
}

async function runAction(page: Page, action: CaptureAction): Promise<void> {
  if ('click' in action) await page.locator(action.click).first().click({ timeout: 10000 })
  else if ('fill' in action) await page.locator(action.fill.selector).fill(action.fill.value)
  else if ('setInputFiles' in action) {
    await page.locator(action.setInputFiles.selector).first().setInputFiles(join(here, action.setInputFiles.file))
  } else await page.locator(action.waitFor).first().waitFor({ state: 'visible', timeout: 10000 })
  await settle(page)
}

async function capture(browser: Browser, baseUrl: string, token: string, spec: CaptureSpec, format: CaptureFormat) {
  const context = await newContext(browser, format, spec.anonymous ? null : token)
  try {
    const page = await context.newPage()
    await serializeExpenseLists(page)
    await page.goto(`${baseUrl}${spec.route}`)
    await settle(page)
    await page.addStyleTag({ content: NO_MOTION_CSS })
    for (const action of spec.actions ?? []) await runAction(page, action)
    if (spec.scrollTo) {
      // On fait défiler le conteneur interne `.app-main`, pas la fenêtre (scrollIntoView décalerait toute la coque).
      await page.locator(spec.scrollTo).first().evaluate((el) => {
        const main = el.closest('.app-main')
        // Marge : l'en-tête collant de la zone de contenu masquerait le haut de l'élément.
        const header = main?.querySelector<HTMLElement>('.app-header')
        const margin = (header?.offsetHeight ?? 0) + 16
        if (main) main.scrollTop += el.getBoundingClientRect().top - main.getBoundingClientRect().top - margin
      })
      await settle(page)
    }
    // Remet le pointeur hors de la page : pas de survol résiduel sur la capture.
    await page.mouse.move(0, 0)
    await page.locator('*:focus').first().evaluate((el) => (el as HTMLElement).blur()).catch(() => {})
    // Laisse finir les derniers rendus différés (icônes, fondus) avant la prise de vue.
    await page.waitForTimeout(600)
    await page.screenshot({
      path: join(outDir, `${spec.id}-${format}.png`),
      fullPage: false,
      animations: 'disabled',
      caret: 'hide',
    })
  } finally {
    await context.close()
  }
}

async function main(): Promise<number> {
  const baseUrl = parseBaseUrl(process.argv.slice(2))
  // `--only=id1,id2` : ne reprendre que certaines captures (mise au point).
  const only = process.argv.find((a) => a.startsWith('--only='))?.slice('--only='.length).split(',')
  mkdirSync(outDir, { recursive: true })
  const token = await login(baseUrl)
  const browser = await chromium.launch({
    // Rendu logiciel et profil de couleur imposé : mêmes pixels d'une exécution à l'autre.
    args: ['--disable-gpu', '--force-color-profile=srgb', '--font-render-hinting=none', '--disable-lcd-text', '--num-raster-threads=1'],
  })
  let produced = 0
  try {
    for (const spec of captures) {
      if (only && !only.includes(spec.id)) continue
      for (const format of spec.formats ?? (['desktop', 'mobile'] as CaptureFormat[])) {
        try {
          await capture(browser, baseUrl, token, spec, format)
          produced++
          console.log(`capture ${spec.id} (${format}) : ok`)
        } catch (error) {
          console.error(`capture ${spec.id} (${format}) : ${error instanceof Error ? error.message : error}`)
          return 1
        }
      }
    }
  } finally {
    await browser.close()
  }
  console.log(`${produced} captures dans ${outDir}`)
  return 0
}

process.exit(await main())
