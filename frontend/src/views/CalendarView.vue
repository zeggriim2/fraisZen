<template>
  <div class="workspace-page">
    <div class="workspace-title">
      <div><span class="eyebrow">MON QUOTIDIEN</span><h1>Un mois bien organisé.</h1><p>Vos déplacements et vos frais, au même endroit.</p></div>
      <button v-if="personStore.activePerson && !brushActive" class="primary-action" @click="openModal(focusedDate)"><span aria-hidden="true">＋</span> Déclarer un frais</button>
    </div>
    <div v-if="!personStore.loading && !personStore.persons.length" class="empty-workspace"><AppIcon name="users" /><h3>Votre espace commence ici</h3><p>Créez un profil pour ajouter vos premiers frais professionnels.</p><RouterLink to="/persons" class="primary-action">Créer mon profil ↗</RouterLink></div>
    <template v-else>
      <div class="month-overview">
        <div><span class="overview-icon blue"><AppIcon name="car" /></span><div><span>Déplacements</span><strong>{{ fmtNumber(stats.travelKm) }} <small>km</small></strong></div><span class="overview-note">{{ stats.travelCount }} trajets</span></div>
        <div><span class="overview-icon mint"><AppIcon name="home" /></span><div><span>Télétravail</span><strong>{{ stats.remoteCount }} <small>jours</small></strong></div><span class="overview-note">{{ fmtEur(stats.remoteTotalAmount) }}</span></div>
        <div><span class="overview-icon peach"><AppIcon name="road" /></span><div><span>Péages</span><strong>{{ fmtNumber(stats.tollAmount, 2, 2) }} <small>€</small></strong></div><span class="overview-note">{{ stats.tollCount }} frais</span></div>
      </div>
      <div class="calendar-layout">
        <section class="calendar-panel" :class="{'brush-mode':brushActive}">
          <div class="calendar-toolbar">
            <div class="period-control"><button class="icon-button" :aria-label="viewMode === 'week' ? 'Semaine précédente' : 'Mois précédent'" @click="prevMonth"><AppIcon name="chevron-left" /></button><select aria-label="Mois" v-model="month"><option v-for="(name, i) in monthNames" :key="i" :value="i">{{ name }}</option></select><select aria-label="Année" v-model="year"><option v-for="y in years" :key="y" :value="y">{{ y }}</option></select><button class="icon-button" :aria-label="viewMode === 'week' ? 'Semaine suivante' : 'Mois suivant'" @click="nextMonth"><AppIcon name="chevron-right" /></button></div>
            <div class="flex items-center gap-2 flex-wrap"><button class="quiet-button" @click="goToday">Aujourd’hui</button><div class="segmented-control" aria-label="Affichage du calendrier"><button :aria-pressed="viewMode === 'month'" :class="{active: viewMode === 'month'}" @click="viewMode = 'month'">Mois</button><button :aria-pressed="viewMode === 'week'" :class="{active: viewMode === 'week'}" @click="viewMode = 'week'">Semaine</button></div></div>
          </div>
          <div class="filters-slot" :class="{'brush-active':brushActive}">
          <div class="category-filters" :inert="brushActive" :aria-hidden="brushActive ? 'true' : undefined"><button :class="{active:selectedCategory === 'all'}" @click="selectedCategory = 'all'" :aria-pressed="selectedCategory === 'all'">Tous les frais</button><button v-for="t in EXPENSE_TYPES" :key="t.value" :class="{active:selectedCategory === t.value}" :aria-pressed="selectedCategory === t.value" @click="selectedCategory = t.value"><span :class="['category-dot',t.dotClass]" />{{ t.label }}</button></div>
          <!-- Le bandeau prend la place des filtres (inutiles en mode pinceau, R1) au lieu de pousser la grille : un glisser commencé sur la poignée ne doit pas voir les cases bouger sous le curseur. -->
          <div v-if="brushActive" ref="brushBanner" class="brush-banner" role="status">
            <div class="brush-banner-text"><strong :title="`Copie de ${brushSourceLabel} : ${brushSourceTypes}`">Copie de {{ brushSourceLabel }} : {{ brushSourceTypes }}</strong><small>Cliquez ou glissez sur les jours à remplir. Échap pour quitter.</small></div>
            <button ref="brushQuitButton" type="button" class="quiet-button" @click="exitBrush">Quitter</button>
          </div>
          </div>
          <p v-if="expenseStore.error" role="alert" class="text-sm text-red-700 px-5 py-2">{{ expenseStore.error }} <button class="underline" @click="load">Réessayer</button></p>
          <p v-if="expenseStore.loading" role="status" class="text-xs text-gray-500 px-5 py-2">Chargement des frais…</p>
          <div class="calendar-weekdays" aria-hidden="true"><span v-for="d in dayHeaders" :key="d.abbr"><span class="sm:hidden">{{ d.letter }}</span><span class="hidden sm:inline">{{ d.abbr }}</span></span></div>
          <!-- Grille ARIA à focus itinérant : un seul jour (et ses boutons) dans l'ordre de tabulation, les flèches pour se déplacer. -->
          <div ref="calendarGrid" class="calendar-grid" :class="{'week-view':viewMode === 'week', 'brush-active':brushActive}" role="grid" :aria-label="gridLabel" @keydown="onGridKeydown">
            <div v-for="(row, r) in visibleRows" :key="r" role="row" class="calendar-row">
              <div
                v-for="(cell,i) in row"
                :key="cell.date"
                class="calendar-day"
                :class="{outside:!cell.inMonth, weekend:i > 4, selected:!brushActive && cell.date === focusedDate, today:cell.isToday, painted:brushActive && brushSelected.has(cell.date), 'copy-source':brushActive && cell.date === brushSource}"
                role="gridcell"
                :data-date="cell.date"
                :aria-label="cellAriaLabel(cell)"
                :aria-selected="brushActive ? brushSelected.has(cell.date) : cell.date === focusedDate"
                :aria-current="cell.isToday ? 'date' : undefined"
                :tabindex="cell.date === tabbableDate ? 0 : -1"
                @click="onCellClick(cell.date)"
                @keydown.enter.self.prevent="onCellKey(cell.date)"
                @keydown.space.self.prevent="onCellKey(cell.date)"
                @pointerdown="onCellPointerDown($event, cell.date)"
                @pointerenter="onCellPointerEnter($event, cell.date)"
              >
                <div class="day-selector">
                  <span aria-hidden="true">{{ cell.day }}</span>
                  <span class="day-tools">
                    <span
                      v-if="skipInfo.has(cell.date)"
                      class="copy-warning"
                      :class="{'whole-day':skipInfo.get(cell.date)!.wholeDay}"
                      :title="skipInfo.get(cell.date)!.messages.join('\n')"
                      aria-hidden="true"
                    >⚠</span>
                    <button
                      v-if="!brushActive && expensesByDate.has(cell.date)"
                      type="button"
                      class="day-copy-handle"
                      :tabindex="cell.date === tabbableDate ? 0 : -1"
                      :aria-label="`Copier la journée du ${longDate(cell.date)}`"
                      title="Glisser pour copier cette journée"
                      @pointerdown.stop="onHandlePointerDown($event, cell.date)"
                      @click.stop="onHandleClick(cell.date)"
                      @keydown.enter.stop
                      @keydown.space.stop
                    ><span aria-hidden="true">⠿</span></button>
                    <button
                      v-if="!brushActive"
                      class="day-plus"
                      :tabindex="cell.date === tabbableDate ? 0 : -1"
                      :aria-label="`Ajouter un frais le ${longDate(cell.date)}`"
                      title="Ajouter un frais"
                      @click.stop="openExpenseForDay(cell.date)"
                    >＋</button>
                  </span>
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
                  @click.stop="onEventClick(e)"
                ><AppIcon :name="expenseIconName(e.type)" class="event-icon" /><span class="event-label">{{ label(e) }}</span></button>
                <button v-if="cell.expenses.length > (viewMode === 'week' ? 10 : 2)" class="more-events" :tabindex="cell.date === tabbableDate ? 0 : -1" @click.stop="onCellClick(cell.date)">+{{ cell.expenses.length - (viewMode === 'week' ? 10 : 2) }} <span class="hidden sm:inline">frais</span></button>
              </div>
            </div>
          </div>
          <div v-if="brushActive" class="brush-bar" role="status">
            <span>{{ brushSummary }}</span>
            <div class="brush-bar-actions">
              <button type="button" class="quiet-button" @click="exitBrush">Annuler</button>
              <button type="button" class="primary-action" :disabled="!brushSelected.size || applying" @click="applyBrush">{{ applying ? 'Copie…' : 'Appliquer' }}</button>
            </div>
          </div>
          <div v-else class="calendar-bottom"><span>Sélectionnez un jour pour retrouver ses frais</span><RouterLink to="/summary">Récapitulatif annuel ↗</RouterLink></div>
        </section>
        <aside class="day-panel">
          <div class="flex justify-between items-center"><span class="eyebrow">VOTRE JOURNÉE</span><span class="count-badge">{{ dayExpenses.length }} frais</span></div><h3>{{ focusedLabel }}</h3>
          <div v-if="!dayExpenses.length" class="day-empty"><span class="day-empty-icon"><AppIcon name="calendar" /></span><p>Une journée à compléter</p><span>Aucun frais{{ selectedCategory !== 'all' ? ' de ce type' : '' }} enregistré.</span></div>
          <div v-else class="day-expenses"><button v-for="e in dayExpenses" :key="e.id" :disabled="brushActive" @click="openDetail(e)"><span :class="['expense-mini-icon',badgeClass(e.type)]"><AppIcon :name="expenseIconName(e.type)" /></span><span><strong>{{ expenseTypeLabel(e.type) }}</strong><small>{{ label(e) }}</small></span><span class="ml-auto">↗</span></button></div>
          <button v-if="!brushActive && expensesByDate.has(focusedDate)" ref="copyDayButton" type="button" class="quiet-button w-full justify-center copy-day-action" @click="startBrushFromPanel">Copier cette journée</button>
          <button v-if="!brushActive" class="quiet-button w-full justify-center" @click="openModal(focusedDate)">＋ Ajouter à cette journée</button>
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
import { ref, shallowRef, computed, watch, nextTick, onMounted, onBeforeUnmount } from 'vue'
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
import { expenseApi, getPublicHolidays } from '@/api/expenseApi'
import type { CopyDayResult } from '@/api/expenseApi'
import { useDayCopyBrush } from '@/composables/useDayCopyBrush'
import { rangeDates } from '@/utils/dayCopy'
import { calendarExpenseQuery } from '@/utils/calendarLoad'
import { duplicateDraft } from '@/utils/duplicate'
import { extractApiError } from '@/utils/apiError'

const { show: showToast } = useToast()
const brush = useDayCopyBrush()
const { active: brushActive, source: brushSource, selected: brushSelected, sourceExpenses: brushSourceExpenses } = brush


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
  // Part de la case qui a le focus : en mode pinceau, elle peut différer du jour affiché.
  const current = new Date((target.dataset.date ?? focusedDate.value) + 'T12:00:00')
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
function openDetail(e: Expense) { if (brushActive.value) return; selectedDate.value = e.date; selectedExpense.value = e; showModal.value = true }
function closeModal() { showModal.value = false; selectedExpense.value = null; duplicateSource.value = null }
async function onSaved() { closeModal(); await load(); showToast('Dépense enregistrée') }
function onDuplicate(e: Expense) {
  const draft = duplicateDraft(e)
  showModal.value = false
  selectedDate.value = draft.date
  selectedExpense.value = null
  duplicateSource.value = draft.prefill
  showModal.value = true
}
async function load() {
  // Sans personne active (liste des personnes pas encore chargée), on attend : le watcher relance.
  const query = calendarExpenseQuery(year.value, month.value, personStore.activePerson?.id)
  if (!query) return
  if (!await expenseStore.fetchByPeriod(query.from, query.to, query.personId)) return
  loadedRange.value = { from: query.from, to: query.to }
  if (brushActive.value) rememberLoadedDays()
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

// ── Mode pinceau : copier une journée sur d'autres jours ──────────────────
const brushBanner = ref<HTMLElement | null>(null)
const brushQuitButton = ref<HTMLButtonElement | null>(null)
const copyDayButton = ref<HTMLButtonElement | null>(null)
const applying = ref(false)
/** Période chargée dans le store (mois affiché, semaines complètes). */
const loadedRange = ref<{ from: string; to: string } | null>(null)
/** Frais vus dans les mois parcourus pendant la peinture, pour prévoir les doublons hors du mois affiché. */
const knownDays = shallowRef(new Map<string, Expense[]>())

/** Tous les frais par date, sans le filtre de catégorie (R1). */
const expensesByDate = computed(() => {
  const map = new Map<string, Expense[]>()
  for (const e of expenseStore.expenses) {
    const list = map.get(e.date)
    if (list) list.push(e)
    else map.set(e.date, [e])
  }
  return map
})

function dayExpensesOf(date: string): Expense[] {
  const range = loadedRange.value
  if (range && date >= range.from && date <= range.to) return expensesByDate.value.get(date) ?? []
  return knownDays.value.get(date) ?? []
}

function rememberLoadedDays() {
  const range = loadedRange.value
  if (!range) return
  const next = new Map(knownDays.value)
  for (const date of rangeDates(range.from, range.to)) next.set(date, expensesByDate.value.get(date) ?? [])
  knownDays.value = next
}

function typeLabel(type: string): string {
  return EXPENSE_TYPES.find(t => t.value === type)?.label ?? type
}

function plural(n: number, singular: string, pluralForm: string): string {
  return `${n} ${n > 1 ? pluralForm : singular}`
}

const brushSourceLabel = computed(() => brushSource.value
  ? new Date(brushSource.value + 'T12:00:00').toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'long' })
  : '')

const brushSourceTypes = computed(() => {
  const counts = new Map<string, number>()
  for (const e of brushSourceExpenses.value) counts.set(e.type, (counts.get(e.type) ?? 0) + 1)
  return [...counts].map(([type, n]) => typeLabel(type) + (n > 1 ? ` ×${n}` : '')).join(' · ')
})

/** Indicateur ⚠ des cases visibles : messages distincts, et si le jour entier sera sauté. */
const skipInfo = computed(() => {
  const info = new Map<string, { messages: string[]; wholeDay: boolean }>()
  if (!brushActive.value) return info
  const sourceTypes = brushSourceExpenses.value.map(e => e.type)
  for (const cell of visibleCells.value) {
    const dayExpenses = dayExpensesOf(cell.date)
    const skips = brush.skipsFor(cell.date, dayExpenses)
    if (!skips.length) continue
    const dayTypes = dayExpenses.map(e => e.type)
    const messages = new Set<string>()
    let wholeDay = false
    for (const skip of skips) {
      if (skip.reason === 'remote_work_conflict') {
        wholeDay = true
        messages.add(sourceTypes.includes('travel') && dayTypes.includes('remote_work')
          ? 'Jour en télétravail : ne sera pas copié'
          : 'Jour avec trajet : ne sera pas copié')
      } else {
        messages.add(`${typeLabel(skip.type)} déjà saisi : ne sera pas copié`)
      }
    }
    info.set(cell.date, { messages: [...messages], wholeDay })
  }
  return info
})

const brushSummary = computed(() => {
  let known = 0
  for (const date of brushSelected.value) known += brush.skipsFor(date, dayExpensesOf(date)).length
  const days = plural(brushSelected.value.size, 'jour', 'jours')
  const planned = `${brush.plannedCount(dayExpensesOf)} frais`
  return `${days} · ${planned} · ${known} ${known > 1 ? 'déjà saisis' : 'déjà saisi'}`
})

function cellAriaLabel(cell: { date: string; expenses: Expense[]; holidayName: string | null }): string {
  let text = cellLabel(cell)
  if (!brushActive.value) return text
  if (cell.date === brushSource.value) text += ' · journée copiée'
  const info = skipInfo.value.get(cell.date)
  if (info) text += ` · ${info.messages.join(' · ')}`
  return text
}

function dayCell(date: string): HTMLElement | null {
  return calendarGrid.value?.querySelector<HTMLElement>(`[data-date="${date}"]`) ?? null
}

/**
 * Le contrôle activé (poignée, « Copier cette journée ») disparaît à l'entrée du pinceau :
 * le focus va sur la case source, sinon sur « Quitter ».
 */
async function startBrush(date: string) {
  brush.start(date, expensesByDate.value.get(date) ?? [])
  knownDays.value = new Map()
  rememberLoadedDays()
  await nextTick()
  ;(dayCell(date) ?? brushQuitButton.value)?.focus({ preventScroll: true })
}

/**
 * Sortie du pinceau (Quitter, Annuler, Échap, après « Appliquer ») : le bandeau et la barre
 * disparaissent ; le focus revient sur la case source, sinon sur « Copier cette journée »,
 * sinon sur la case du jour affiché dans « Votre journée ».
 */
async function exitBrush() {
  const source = brushSource.value
  brush.quit()
  await nextTick()
  const target = (source ? dayCell(source) : null) ?? copyDayButton.value ?? dayCell(focusedDate.value)
  target?.focus({ preventScroll: true })
}

async function startBrushFromPanel() {
  await startBrush(focusedDate.value)
  brushBanner.value?.scrollIntoView({ block: 'nearest', behavior: 'smooth' })
}

// Glissé à la souris : pas de glissé au toucher, le toucher bascule le jour (click).
let pointerDragging = false
let dragMoved = false
let suppressClick = false

function onHandlePointerDown(event: PointerEvent, date: string) {
  if (event.pointerType === 'touch' || event.button !== 0) return
  void startBrush(date)
  pointerDragging = true
  dragMoved = false
  brush.dragFrom(date)
}

function onHandleClick(date: string) {
  if (!brushActive.value || brushSource.value !== date) void startBrush(date)
}

function onCellPointerDown(event: PointerEvent, date: string) {
  if (!brushActive.value || event.pointerType === 'touch' || event.button !== 0) return
  pointerDragging = true
  dragMoved = false
  brush.dragFrom(date)
}

function onCellPointerEnter(event: PointerEvent, date: string) {
  if (!pointerDragging || event.pointerType === 'touch') return
  if (!(event.buttons & 1)) { endPointerDrag(); return }
  dragMoved = true
  brush.dragOver(date)
}

function endPointerDrag() {
  if (!pointerDragging) return
  pointerDragging = false
  brush.dragEnd()
  if (dragMoved) {
    // Le clic qui suit le relâchement ne doit pas retirer le jour d'arrivée.
    suppressClick = true
    setTimeout(() => { suppressClick = false }, 0)
  }
}

function onCellClick(date: string) {
  if (!brushActive.value) { focusDay(date); return }
  if (suppressClick) { suppressClick = false; return }
  brush.toggle(date)
}

function onCellKey(date: string) {
  if (brushActive.value) brush.toggle(date)
  else focusDay(date)
}

function onEventClick(e: Expense) {
  if (brushActive.value) onCellClick(e.date)
  else openDetail(e)
}

function onWindowKeydown(event: KeyboardEvent) {
  if (event.key !== 'Escape' || !brushActive.value) return
  if (showModal.value || showBulkModal.value || showCsvImport.value) return
  void exitBrush()
}

function copyToastMessage(result: CopyDayResult): string {
  const created = `${result.created} ${result.created > 1 ? 'frais créés' : 'frais créé'}`
  const skipped = result.skipped.length
  return skipped ? `${created} · ${skipped} ${skipped > 1 ? 'déjà présents' : 'déjà présent'}` : created
}

async function undoCopy(seriesId: string, personId: string) {
  try {
    await expenseApi.deleteSeries(seriesId, personId)
    await load()
    showToast('Copie annulée')
  } catch (e: unknown) {
    showToast(extractApiError(e, 'Impossible d’annuler la copie.'), 'error')
  }
}

async function applyBrush() {
  const person = personStore.activePerson
  if (!person || applying.value) return
  applying.value = true
  try {
    const result = await brush.apply(person.id)
    await load()
    await exitBrush()
    showToast(
      copyToastMessage(result),
      'success',
      10000,
      result.created > 0 ? { label: 'Annuler', run: () => undoCopy(result.seriesId, person.id) } : undefined,
    )
  } catch (e: unknown) {
    showToast(extractApiError(e, 'La copie a échoué.'), 'error')
  } finally {
    applying.value = false
  }
}

// La journée source appartient à la personne active : on sort du pinceau si elle change.
watch(() => personStore.activePerson?.id, () => brush.quit())

onMounted(() => {
  window.addEventListener('keydown', onWindowKeydown)
  window.addEventListener('pointerup', endPointerDrag)
  window.addEventListener('pointercancel', endPointerDrag)
})
onBeforeUnmount(() => {
  window.removeEventListener('keydown', onWindowKeydown)
  window.removeEventListener('pointerup', endPointerDrag)
  window.removeEventListener('pointercancel', endPointerDrag)
})
</script>
