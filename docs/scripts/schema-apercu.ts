// Régénère les aperçus animés du README à partir de docs/schema/index.html :
// `npm run schema:apercu` (depuis docs/). Prérequis : ffmpeg et le Chromium de Playwright.
import { execFileSync } from 'node:child_process'
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { dirname, join } from 'node:path'
import { fileURLToPath, pathToFileURL } from 'node:url'
import { chromium, type Browser } from 'playwright'

const schemaDir = join(dirname(fileURLToPath(import.meta.url)), '..', 'schema')

const FRAME_MS = 100
// Durée maximale d'une image fixe : la page laisse plus de temps, pour lire la légende complète.
const HOLD_MS = 1700
const LAST_HOLD_MS = 4000

// Le README affiche l'image réduite : textes plus grands, légende au-dessus, ni boutons ni sous-titres.
const PREVIEW_CSS = `
*{transition:none!important}
header,footer,.ctl,#bar,#cap p,.node small{display:none!important}
main{display:flex;flex-direction:column;padding-bottom:20px}
#player{order:-1;position:static;margin:0;border:0;background:none}
.row{padding-block:16px 14px}
#cap strong{font-size:30px!important;letter-spacing:-.03em}
.zone h2{font-size:20px}
.node b{font-size:18px}
.checks p,.checks button{font-size:17px}
.inner span,#wires text{font-size:14px}`

async function record(browser: Browser, colorScheme: 'light' | 'dark', output: string): Promise<void> {
  const frames = mkdtempSync(join(tmpdir(), 'schema-'))
  const page = await browser.newPage({ viewport: { width: 1200, height: 1100 }, colorScheme })
  try {
    // Horloge simulée : chaque image avance exactement de FRAME_MS, quelle que soit la machine.
    await page.clock.install({ time: 0 })
    await page.goto(pathToFileURL(join(schemaDir, 'index.html')).href)
    await page.evaluate(() => document.fonts.ready)
    await page.addStyleTag({ content: PREVIEW_CSS })
    await page.clock.pauseAt(60_000)
    await page.evaluate(() => document.querySelector<HTMLButtonElement>('#replay')?.click())

    const shots: { file: string; ms: number }[] = []
    let previous: Buffer | null = null
    for (let finished = false; !finished; ) {
      await page.clock.runFor(FRAME_MS)
      finished = await page.evaluate(() => document.querySelector('#play-t')?.textContent === 'Lecture')
      const image = await page.locator('main').screenshot()
      if (previous?.equals(image)) {
        shots[shots.length - 1].ms += FRAME_MS
        continue
      }
      previous = image
      const file = join(frames, `${String(shots.length).padStart(4, '0')}.png`)
      writeFileSync(file, image)
      shots.push({ file, ms: FRAME_MS })
    }

    const last = shots[shots.length - 1]
    const list = shots.map((s) => `file '${s.file}'\nduration ${Math.min(s.ms, s === last ? LAST_HOLD_MS : HOLD_MS) / 1000}`)
    const listFile = join(frames, 'images.txt')
    writeFileSync(listFile, `${list.join('\n')}\nfile '${last.file}'\n`)
    execFileSync('ffmpeg', [
      '-v', 'error', '-y', '-f', 'concat', '-safe', '0', '-i', listFile,
      '-lavfi', 'split[a][b];[a]palettegen=max_colors=64:stats_mode=full[p];[b][p]paletteuse=dither=none:diff_mode=rectangle',
      '-fps_mode', 'vfr', '-loop', '0', '-final_delay', String(LAST_HOLD_MS / 10), output,
    ])
    console.log(`${output} : ${shots.length} images`)
  } finally {
    await page.close()
    rmSync(frames, { recursive: true, force: true })
  }
}

const browser = await chromium.launch()
try {
  await record(browser, 'light', join(schemaDir, 'apercu-clair.gif'))
  await record(browser, 'dark', join(schemaDir, 'apercu-sombre.gif'))
} finally {
  await browser.close()
}
