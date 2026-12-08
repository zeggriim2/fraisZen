import type { ExpenseType } from '../types/index.ts'

export type SkipReason = 'same_type' | 'remote_work_conflict'

export interface PredictedSkip {
  type: ExpenseType
  reason: SkipReason
}

function toUtc(date: string): number {
  const [y, m, d] = date.split('-').map(Number)
  return Date.UTC(y, m - 1, d)
}

function fromUtc(ms: number): string {
  return new Date(ms).toISOString().slice(0, 10)
}

/** Faux le samedi, le dimanche et les jours fériés. */
export function isWorkingDay(date: string, holidays: Record<string, string>): boolean {
  const day = new Date(toUtc(date)).getUTCDay()
  return day !== 0 && day !== 6 && !(date in holidays)
}

/** Toutes les dates de min(a, b) à max(a, b) incluses. */
export function rangeDates(a: string, b: string): string[] {
  const start = Math.min(toUtc(a), toUtc(b))
  const end = Math.max(toUtc(a), toUtc(b))
  const dates: string[] = []
  for (let ms = start; ms <= end; ms += 86_400_000) {
    dates.push(fromUtc(ms))
  }
  return dates
}

/** Ajoute les jours ouvrés de la plage (R9), jamais la source. */
export function paintRange(
  selected: ReadonlySet<string>,
  a: string,
  b: string,
  source: string,
  holidays: Record<string, string>,
): Set<string> {
  const next = new Set(selected)
  for (const date of rangeDates(a, b)) {
    if (date !== source && isWorkingDay(date, holidays)) {
      next.add(date)
    }
  }
  return next
}

/** Ajoute ou retire un jour, week-end et fériés compris (R9) ; la source n'est jamais ajoutée. */
export function toggleDay(selected: ReadonlySet<string>, date: string, source: string): Set<string> {
  const next = new Set(selected)
  if (date === source) {
    return next
  }
  if (next.has(date)) {
    next.delete(date)
  } else {
    next.add(date)
  }
  return next
}

/**
 * Même règle que DayCopyPolicy côté serveur (R3, R3 bis) : une entrée par frais source
 * (l'appelant passe un type par frais, doublons inclus), dans l'ordre source ;
 * reflète la liste `skipped` du serveur.
 */
export function predictSkips(sourceTypes: ExpenseType[], existingTypes: ExpenseType[]): PredictedSkip[] {
  const conflict =
    (sourceTypes.includes('travel') && existingTypes.includes('remote_work')) ||
    (sourceTypes.includes('remote_work') && existingTypes.includes('travel'))

  const skips: PredictedSkip[] = []
  for (const type of sourceTypes) {
    if (conflict) {
      skips.push({ type, reason: 'remote_work_conflict' })
    } else if (existingTypes.includes(type)) {
      skips.push({ type, reason: 'same_type' })
    }
  }
  return skips
}

/** Années distinctes, triées. */
export function yearsOf(dates: Iterable<string>): number[] {
  const years = new Set<number>()
  for (const date of dates) {
    years.add(Number(date.slice(0, 4)))
  }
  return [...years].sort((x, y) => x - y)
}
