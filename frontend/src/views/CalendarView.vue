<template>
  <div class="workspace-page">
    <div class="workspace-title">
      <div><span class="eyebrow">MON QUOTIDIEN</span><h2>Un mois bien organisé.</h2><p>Vos déplacements et vos frais, au même endroit.</p></div>
      <button v-if="personStore.activePerson" class="primary-action" @click="openModal(focusedDate)"><span aria-hidden="true">＋</span> Déclarer un frais</button>
    </div>
    <div v-if="!personStore.loading && !personStore.persons.length" class="empty-workspace"><AppIcon name="users" /><h3>Votre espace commence ici</h3><p>Créez un profil pour ajouter vos premiers frais professionnels.</p><RouterLink to="/persons" class="primary-action">Créer mon profil ↗</RouterLink></div>
    <template v-else>
      <div class="month-overview">
        <div><span class="overview-icon blue"><AppIcon name="car" /></span><div><span>Déplacements</span><strong>{{ fmtNumber(stats.travelKm) }} <small>km</small></strong></div><span class="overview-note">{{ stats.travelCount }} trajets</span></div>
        <div><span class="overview-icon mint"><AppIcon name="home" /></span><div><span>Télétravail</span><strong>{{ stats.remoteCount }} <small>jours</small></strong></div><span class="overview-note">{{ fmtEur(stats.remoteTotalAmount) }}</span></div>
        <div><span class="overview-icon peach"><AppIcon name="road" /></span><div><span>Péages</span><strong>{{ fmtNumber(stats.tollAmount, 2, 2) }} <small>€</small></strong></div><span class="overview-note">{{ stats.tollCount }} frais</span></div>
      </div>
      <div class="calendar-layout">
        <section class="calendar-panel">
          <div class="calendar-toolbar">
            <div class="period-control"><button class="icon-button" :aria-label="viewMode === 'week' ? 'Semaine précédente' : 'Mois précédent'" @click="prevMonth"><AppIcon name="chevron-left" /></button><select aria-label="Mois" v-model="month"><option v-for="(name, i) in monthNames" :key="i" :value="i">{{ name }}</option></select><select aria-label="Année" v-model="year"><option v-for="y in years" :key="y" :value="y">{{ y }}</option></select><button class="icon-button" :aria-label="viewMode === 'week' ? 'Semaine suivante' : 'Mois suivant'" @click="nextMonth"><AppIcon name="chevron-right" /></button></div>
            <div class="flex items-center gap-2 flex-wrap"><button class="quiet-button" @click="goToday">Aujourd’hui</button><div class="segmented-control" aria-label="Affichage du calendrier"><button :aria-pressed="viewMode === 'month'" :class="{active: viewMode === 'month'}" @click="viewMode = 'month'">Mois</button><button :aria-pressed="viewMode === 'week'" :class="{active: viewMode === 'week'}" @click="viewMode = 'week'">Semaine</button></div></div>
          </div>
          <div class="category-filters"><button :class="{active:selectedCategory === 'all'}" @click="selectedCategory = 'all'" :aria-pressed="selectedCategory === 'all'">Tous les frais</button><button v-for="t in EXPENSE_TYPES" :key="t.value" :class="{active:selectedCategory === t.value}" :aria-pressed="selectedCategory === t.value" @click="selectedCategory = t.value"><span :class="['category-dot',t.dotClass]" />{{ t.label }}</button></div>
          <p v-if="expenseStore.error" role="alert" class="text-sm text-red-700 px-5 py-2">{{ expenseStore.error }} <button class="underline" @click="load">Réessayer</button></p>
          <p v-if="expenseStore.loading" role="status" class="text-xs text-gray-500 px-5 py-2">Chargement des frais…</p>
          <div class="calendar-weekdays" aria-hidden="true"><span v-for="d in dayHeaders" :key="d.abbr"><span class="sm:hidden">{{ d.letter }}</span><span class="hidden sm:inline">{{ d.abbr }}</span></span></div>
          <!-- Grille ARIA à focus itinérant : un seul jour (et ses boutons) dans l'ordre de tabulation, les flèches pour se déplacer. -->
          <div ref="calendarGrid" class="calendar-grid" :class="{'week-view':viewMode === 'week'}" role="grid" :aria-label="gridLabel" @keydown="onGridKeydown">
            <div v-for="(row, r) in visibleRows" :key="r" role="row" class="calendar-row">
              <div
                v-for="(cell,i) in row"
                :key="cell.date"
                class="calendar-day"
                :class="{outside:!cell.inMonth, weekend:i > 4, selected:cell.date === focusedDate, today:cell.isToday}"
                role="gridcell"
                :data-date="cell.date"
                :aria-label="cellLabel(cell)"
                :aria-selected="cell.date === focusedDate"
                :aria-current="cell.isToday ? 'date' : undefined"
                :tabindex="cell.date === tabbableDate ? 0 : -1"
                @click="focusDay(cell.date)"
                @keydown.enter.self.prevent="focusDay(cell.date)"
                @keydown.space.self.prevent="focusDay(cell.date)"
              >
                <div class="day-selector">
                  <span aria-hidden="true">{{ cell.day }}</span>
                  <button
                    class="day-plus"
                    :tabindex="cell.date === tabbableDate ? 0 : -1"
                    :aria-label="`Ajouter un frais le ${longDate(cell.date)}`"
                    title="Ajouter un frais"
                    @click.stop="openExpenseForDay(cell.date)"
                  >＋</button>
                </div>
                <span v-if="cell.isHoliday" class="holiday-label" aria-hidden="true" :title="cell.holidayName ?? ''"><span class="sm:hidden">Férié</span><span class="hidden sm:inline">{{ cell.holidayName }}</span></span>
                <button
                  v-for="e in cell.expenses.slice(0,viewMode === 'week' ? 10 : 2)"
                  :key="e.id"
                  class="calendar-event"
                  :class="badgeClass(e.type)"
                  :tabindex="cell.date === tabbableDate ? 0 : -1"
                  :aria-label="`${expenseTypeLabel(e.type)} : ${label(e)}`"
                  :title="`${expenseTypeLabel(e.type)} : ${label(e)}`"
                  @click.stop="openDetail(e)"
                ><AppIcon :name="expenseIconName(e.type)" class="event-icon" /><span class="event-label">{{ label(e) }}</span></button>
                <button v-if="cell.expenses.length > (viewMode === 'week' ? 10 : 2)" class="more-events" :tabindex="cell.date === tabbableDate ? 0 : -1" @click.stop="focusDay(cell.date)">+{{ cell.expenses.length - (viewMode === 'week' ? 10 : 2) }} <span class="hidden sm:inline">frais</span></button>
              </div>
            </div>
          </div>
          <div class="calendar-bottom"><span>Sélectionnez un jour pour retrouver ses frais</span><RouterLink to="/summary">Récapitulatif annuel ↗</RouterLink></div>
        </section>
        <aside class="day-panel">
          <div class="flex justify-between items-center"><span class="eyebrow">VOTRE JOURNÉE</span><span class="count-badge">{{ dayExpenses.length }} frais</span></div><h3>{{ focusedLabel }}</h3>
          <div v-if="!dayExpenses.length" class="day-empty"><span class="day-empty-icon"><AppIcon name="calendar" /></span><p>Une journée à compléter</p><span>Aucun frais{{ selectedCategory !== 'all' ? ' de ce type' : '' }} enregistré.</span></div>
          <div v-else class="day-expenses"><button v-for="e in dayExpenses" :key="e.id" @click="openDetail(e)"><span :class="['expense-mini-icon',badgeClass(e.type)]"><AppIcon :name="expenseIconName(e.type)" /></span><span><strong>{{ expenseTypeLabel(e.type) }}</strong><small>{{ label(e) }}</small></span><span class="ml-auto">↗</span></button></div>
          <button class="quiet-button w-full justify-center" @click="openModal(focusedDate)">＋ Ajouter à cette journée</button>
          <div class="routine-panel"><span class="eyebrow">GAGNEZ DU TEMPS</span><AppIcon name="repeat" /><h4>Un trajet.<br />Toute votre semaine.</h4><p>Préparez vos déplacements habituels en une seule fois.</p><button class="primary-action" @click="showBulkModal = true">Trajets récurrents ↗</button></div>
          <button class="import-action" @click="showCsvImport = true"><AppIcon name="upload" /><span>Importer un relevé CSV</span><span class="ml-auto">↗</span></button>
        </aside>
      </div>
    </template>
    <BulkTripModal v-if="showBulkModal && personStore.activePerson" :person-id="personStore.activePerson.id" :year="year" :month="month" :public-holidays="publicHolidays" @close="showBulkModal = false" @generated="onBulkGenerated" />
    <ExpenseModal v-if="showModal" :date="selectedDate!" :expense="selectedExpense" :prefill="duplicateSource" @close="closeModal" @saved="onSaved" @duplicate="onDuplicate" />
    <CsvImportModal v-if="showCsvImport" @close="showCsvImport = false" @imported="onCsvImported" />
  </div>
</template>

<script setup lang="ts">
import { fmtEur, fmtNumber } from '@/utils/formatting'
import { ref, computed, watch, nextTick, onMounted } from 'vue'
import { usePersonStore } from '@/stores/personStore'
import { useExpenseStore } from '@/stores/expenseStore'
import { useAuthStore } from '@/stores/authStore'
import { useToast } from '@/composables/useToast'
import { EXPENSE_TYPES, expenseBadgeClass, expenseIconName, expenseTypeLabel } from '@/utils/expense'
import type { Expense, TravelExpense, TollExpense, MealExpense } from '@/types'
import ExpenseModal from '@/components/expense/ExpenseModal.vue'
import CsvImportModal from '@/components/expense/CsvImportModal.vue'
import BulkTripModal from '@/components/expense/BulkTripModal.vue'
import AppIcon from '@/components/ui/AppIcon.vue'
import { ParkingExpense } from '@/types'
import { getPublicHolidays } from '@/api/expenseApi'

const { show: showToast } = useToast()


const personStore = usePersonStore()
const expenseStore = useExpenseStore()
const authStore = useAuthStore()

const today = new Date()
const year = ref(authStore.user?.defaultYear ?? today.getFullYear())
const month = ref(today.getMonth())
const publicHolidays = ref<Record<string, string>>({})

const dayHeaders = [
  { letter: 'L', abbr: 'Lun' },
  { letter: 'M', abbr: 'Mar' },
  { letter: 'M', abbr: 'Mer' },
  { letter: 'J', abbr: 'Jeu' },
  { letter: 'V', abbr: 'Ven' },
  { letter: 'S', abbr: 'Sam' },
  { letter: 'D', abbr: 'Dim' },
]

async function loadHolidays() {
  try {
    publicHolidays.value = await getPublicHolidays(year.value)
  } catch {
    publicHolidays.value = {}
  }
}

watch(() => authStore.user, (u) => {
  if (u?.defaultYear != null) year.value = u.defaultYear
}, { immediate: true })

const monthNames = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre']
const years = Array.from({ length: 8 }, (_, i) => today.getFullYear() - 5 + i)
const showModal = ref(false)
const showCsvImport = ref(false)
const showBulkModal = ref(false)
const selectedDate = ref<string | null>(null)
const selectedExpense = ref<Expense | null>(null)
const duplicateSource = ref<Expense | null>(null)

function toDateStr(d: Date): string {
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

const from = computed(() => toDateStr(new Date(year.value, month.value, 1)))
const to = computed(() => toDateStr(new Date(year.value, month.value + 1, 0)))

const viewMode = ref<'month' | 'week'>('month')
const focusedDate = ref(toDateStr(new Date(year.value, month.value, Math.min(today.getDate(), new Date(year.value, month.value + 1, 0).getDate()))))
const selectedCategory = ref('all')
const filteredExpenses = computed(() => expenseStore.expenses.filter(e => selectedCategory.value === 'all' || e.type === selectedCategory.value))
const dayExpenses = computed(() => filteredExpenses.value.filter(e => e.date === focusedDate.value))
const focusedLabel = computed(() => new Date(focusedDate.value + 'T12:00:00').toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }))
const visibleCells = computed(() => {
  if (viewMode.value === 'month') return cells.value
  const index = cells.value.findIndex(c => c.date === focusedDate.value)
  const start = index < 0 ? 0 : Math.floor(index / 7) * 7
  return cells.value.slice(start, start + 7)
})
function focusDay(date: string) {
  focusedDate.value = date
  const selected = new Date(date + 'T12:00:00')
  month.value = selected.getMonth()
  year.value = selected.getFullYear()
}
function moveWeek(direction: number) {
  const selected = new Date(focusedDate.value + 'T12:00:00')
  selected.setDate(selected.getDate() + direction * 7)
  focusDay(toDateStr(selected))
}

// ── Grille accessible au clavier ──────────────────────────────────────────
const calendarGrid = ref<HTMLElement | null>(null)

/** Les cases par semaine, pour les lignes role="row" de la grille. */
const visibleRows = computed(() => {
  const rows = []
  for (let i = 0; i < visibleCells.value.length; i += 7) rows.push(visibleCells.value.slice(i, i + 7))
  return rows
})

/** Le seul jour dont la case et les boutons sont atteignables par Tab : le jour affiché, sinon le premier jour du mois visible. */
const tabbableDate = computed(() => {
  const cellsShown = visibleCells.value
  if (cellsShown.some(c => c.date === focusedDate.value)) return focusedDate.value
  return (cellsShown.find(c => c.inMonth) ?? cellsShown[0])?.date
})

const gridLabel = computed(() => `${monthNames[month.value]} ${year.value}`)

function longDate(date: string): string {
  return new Date(date + 'T12:00:00').toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' })
}

function cellLabel(cell: { date: string; expenses: Expense[]; holidayName: string | null }): string {
  const count = cell.expenses.length
  const holiday = cell.holidayName ? `, ${cell.holidayName}` : ''
  return `${longDate(cell.date)}${holiday}, ${count === 0 ? 'aucun frais' : `${count} frais`}`
}

/**
 * Flèches : jour ou semaine voisine ; Début/Fin : bout de la semaine ; Page préc./suiv. : mois voisin.
 * Seule la case elle-même navigue : les boutons internes (＋, frais) gardent leur comportement natif,
 * et les raccourcis avec Alt/Ctrl/Cmd (retour arrière du navigateur…) ne sont pas interceptés.
 * Le focus est déplacé après le rendu, une fois la nouvelle case présente dans la grille.
 */
async function onGridKeydown(event: KeyboardEvent) {
  const target = event.target as HTMLElement
  if (target.getAttribute('role') !== 'gridcell') return
  if (event.altKey || event.ctrlKey || event.metaKey) return
  const current = new Date(focusedDate.value + 'T12:00:00')
  const weekday = (current.getDay() + 6) % 7
  const next = new Date(current)
  switch (event.key) {
    case 'ArrowLeft': next.setDate(current.getDate() - 1); break
    case 'ArrowRight': next.setDate(current.getDate() + 1); break
    case 'ArrowUp': next.setDate(current.getDate() - 7); break
    case 'ArrowDown': next.setDate(current.getDate() + 7); break
    case 'Home': next.setDate(current.getDate() - weekday); break
    case 'End': next.setDate(current.getDate() + 6 - weekday); break
    case 'PageUp': next.setMonth(current.getMonth() - 1, Math.min(current.getDate(), new Date(current.getFullYear(), current.getMonth(), 0).getDate())); break
    case 'PageDown': next.setMonth(current.getMonth() + 1, Math.min(current.getDate(), new Date(current.getFullYear(), current.getMonth() + 2, 0).getDate())); break
    default: return
  }
  event.preventDefault()
  focusDay(toDateStr(next))
  await nextTick()
  calendarGrid.value?.querySelector<HTMLElement>(`[role="gridcell"][data-date="${focusedDate.value}"]`)?.focus()
}
const cells = computed(() => {
  const first = new Date(year.value, month.value, 1)
  const last = new Date(year.value, month.value + 1, 0)
  const offset = (first.getDay() + 6) % 7
  const result = []
  const todayStr = toDateStr(today)

  for (let i = 0; i < offset; i++) {
    const d = new Date(year.value, month.value, 1 - (offset - i))
    result.push({ date: toDateStr(d), day: d.getDate(), inMonth: false, isToday: false, isHoliday: false, holidayName: null, expenses: filteredExpenses.value.filter(e => e.date === toDateStr(d)) })
  }
  for (let d = 1; d <= last.getDate(); d++) {
    const dateStr = toDateStr(new Date(year.value, month.value, d))
    result.push({ date: dateStr, day: d, inMonth: true, isToday: dateStr === todayStr, isHoliday: !!publicHolidays.value[dateStr], holidayName: publicHolidays.value[dateStr] ?? null, expenses: filteredExpenses.value.filter(e => e.date === dateStr) })
  }
  const total = Math.ceil(result.length / 7) * 7
  for (let n = 1; result.length < total; n++) {
    const d = new Date(year.value, month.value + 1, n)
    result.push({ date: toDateStr(d), day: d.getDate(), inMonth: false, isToday: false, isHoliday: false, holidayName: null, expenses: filteredExpenses.value.filter(e => e.date === toDateStr(d)) })
  }
  return result
})

const stats = computed(() => {
  const es = expenseStore.expenses.filter(e => e.date >= from.value && e.date <= to.value)
  const remote = es.filter(e => e.type === 'remote_work')
  return {
    travelCount: es.filter(e => e.type === 'travel').length,
    travelKm: es.filter(e => e.type === 'travel').reduce((s, e) => { const t = e as TravelExpense; return s + ((t.distanceKm ?? 0) * (t.roundTrip ? 2 : 1)) }, 0),
    remoteCount: remote.length,
    remoteTotalAmount: remote.reduce((s, e) => s + e.amount, 0),
    tollCount: es.filter(e => e.type === 'toll').length,
    tollAmount: es.filter(e => e.type === 'toll').reduce((s, e) => s + ((e as TollExpense).tollAmount ?? 0), 0),
  }
})

function badgeClass(type: string) { return expenseBadgeClass(type) }

function label(e: Expense): string {
  if (e.type === 'travel') { const t = e as TravelExpense; return t.arrival ? `→ ${t.arrival}` : `${t.distanceKm} km` }
  if (e.type === 'remote_work') return `${fmtEur(e.amount)}`
  if (e.type === 'toll') return `${fmtEur((e as TollExpense).tollAmount)}`
  if (e.type === 'meal') return `${fmtEur((e as MealExpense).mealAmount)}`
  if (e.type === 'parking') return `${fmtEur((e as ParkingExpense).parkingAmount)}`
  return ''
}

function openModal(date: string) { selectedDate.value = date; selectedExpense.value = null; showModal.value = true }
function openExpenseForDay(date: string) {
  focusDay(date)
  openModal(date)
}
function openDetail(e: Expense) { selectedDate.value = e.date; selectedExpense.value = e; showModal.value = true }
function closeModal() { showModal.value = false; selectedExpense.value = null; duplicateSource.value = null }
async function onSaved() { closeModal(); await load(); showToast('Dépense enregistrée') }
function onDuplicate(e: Expense) {
  showModal.value = false
  selectedDate.value = toDateStr(new Date())
  selectedExpense.value = null
  duplicateSource.value = e
  showModal.value = true
}
async function load() {
  const start = new Date(year.value, month.value, 1)
  start.setDate(start.getDate() - (start.getDay() + 6) % 7)
  const end = new Date(year.value, month.value + 1, 0)
  end.setDate(end.getDate() + (7 - end.getDay()) % 7)
  await expenseStore.fetchByPeriod(toDateStr(start), toDateStr(end), personStore.activePerson?.id)
}
async function onCsvImported(count: number) { showCsvImport.value = false; await load(); if (count) showToast(`${count} frais importés avec succès`) }
async function onBulkGenerated(count: number) { showBulkModal.value = false; await load(); if (count) showToast(`${count} trajet${count > 1 ? 's' : ''} généré${count > 1 ? 's' : ''} avec succès`) }
function prevMonth() { if (viewMode.value === 'week') { moveWeek(-1); return } if (month.value === 0) { month.value = 11; year.value-- } else month.value-- }
function nextMonth() { if (viewMode.value === 'week') { moveWeek(1); return } if (month.value === 11) { month.value = 0; year.value++ } else month.value++ }
function goToday() { focusedDate.value = toDateStr(today); month.value = today.getMonth(); year.value = today.getFullYear() }

watch([month, year], () => { if (!focusedDate.value.startsWith(`${year.value}-${String(month.value + 1).padStart(2, '0')}`)) focusedDate.value = toDateStr(new Date(year.value, month.value, 1)) })
watch(year, loadHolidays, { immediate: true })
watch([month, year, () => personStore.activePerson], load)
onMounted(load)
</script>
