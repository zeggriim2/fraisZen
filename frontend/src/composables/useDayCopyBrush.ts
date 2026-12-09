import { ref, shallowRef, watch } from 'vue'
import type { Ref } from 'vue'
import type { Expense } from '@/types'
import { expenseApi, getPublicHolidays } from '@/api/expenseApi'
import type { CopyDayResult } from '@/api/expenseApi'
import { paintRange, predictSkips, toggleDay, yearsOf } from '@/utils/dayCopy'

interface Drag {
  anchor: string
  base: Set<string>
  end: string | null
}

/**
 * État du mode pinceau (copie d'une journée). Aucune règle ici : sélection,
 * week-ends/fériés et doublons sont délégués à `utils/dayCopy`.
 */
export function useDayCopyBrush() {
  const active = ref(false)
  const source = ref<string | null>(null)
  const sourceExpenses: Ref<Expense[]> = shallowRef([])
  const selected: Ref<Set<string>> = shallowRef(new Set())

  const holidays = shallowRef<Record<string, string>>({})
  const holidayRequests = new Map<number, Promise<void>>()

  /** Glissé en cours. */
  let drag: Drag | null = null
  /** Dernier glissé terminé, tant qu'aucun clic n'a modifié la sélection depuis. */
  let lastDrag: Drag | null = null

  function loadHolidays(years: number[]): void {
    for (const year of years) {
      if (holidayRequests.has(year)) continue
      const request = getPublicHolidays(year)
        .then(h => {
          holidays.value = { ...holidays.value, ...h }
          repaint()
        })
        .catch(() => {
          // Réessaiera au prochain besoin ; le serveur ne filtre pas les fériés (R9).
          holidayRequests.delete(year)
        })
      holidayRequests.set(year, request)
    }
  }

  /** Rejoue le glissé avec les fériés arrivés entre-temps. */
  function repaint(): void {
    const d = drag ?? lastDrag
    if (!active.value || !source.value || !d || d.end === null) return
    selected.value = paintRange(d.base, d.anchor, d.end, source.value, holidays.value)
  }

  watch(selected, s => loadHolidays(yearsOf(s)))

  function start(date: string, expenses: Expense[]): void {
    active.value = true
    source.value = date
    sourceExpenses.value = [...expenses]
    selected.value = new Set()
    drag = null
    lastDrag = null
    loadHolidays(yearsOf([date]))
  }

  function toggle(date: string): void {
    if (!active.value || !source.value) return
    lastDrag = null
    selected.value = toggleDay(selected.value, date, source.value)
  }

  function dragFrom(date: string): void {
    if (!active.value) return
    drag = { anchor: date, base: new Set(selected.value), end: null }
    lastDrag = null
    loadHolidays(yearsOf([date]))
  }

  function dragOver(date: string): void {
    if (!active.value || !source.value || !drag) return
    if (drag.end === null && date === drag.anchor) return
    drag.end = date
    loadHolidays(yearsOf([drag.anchor, date]))
    selected.value = paintRange(drag.base, drag.anchor, date, source.value, holidays.value)
  }

  function dragEnd(): void {
    if (drag && drag.end !== null) lastDrag = drag
    drag = null
  }

  /** Une entrée par frais source qui ne sera pas créé ce jour-là (R3, R3 bis). */
  function skipsFor(date: string, dayExpenses: Expense[]): ReturnType<typeof predictSkips> {
    if (!active.value || date === source.value) return []
    return predictSkips(
      sourceExpenses.value.map(e => e.type),
      dayExpenses.map(e => e.type),
    )
  }

  /** Nombre de frais qui seront créés sur les jours peints. */
  function plannedCount(dayExpensesOf: (d: string) => Expense[]): number {
    let count = 0
    for (const date of selected.value) {
      count += sourceExpenses.value.length - skipsFor(date, dayExpensesOf(date)).length
    }
    return count
  }

  async function apply(personId: string): Promise<CopyDayResult> {
    if (!source.value || selected.value.size === 0) {
      throw new Error('Aucun jour à copier.')
    }
    return expenseApi.copyDay({
      personId,
      sourceDate: source.value,
      targetDates: [...selected.value].sort(),
    })
  }

  function quit(): void {
    active.value = false
    source.value = null
    sourceExpenses.value = []
    selected.value = new Set()
    drag = null
    lastDrag = null
  }

  return {
    active,
    source,
    sourceExpenses,
    selected,
    start,
    toggle,
    dragFrom,
    dragOver,
    dragEnd,
    skipsFor,
    plannedCount,
    apply,
    quit,
  }
}
