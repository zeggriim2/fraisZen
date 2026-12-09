<template>
  <div class="workspace-page trips-workspace">
    <!-- Header -->
    <div class="workspace-title flex items-center gap-3 mb-6">
      <router-link to="/summary" class="trips-back-link" aria-label="Retour au récapitulatif">
        <AppIcon name="chevron-left" />
      </router-link>
      <h1 class="text-xl font-semibold text-gray-900">Détail des trajets</h1>
      <span v-if="personStore.activePerson" class="text-sm text-gray-500">— {{ personStore.activePerson.fullName }}</span>
    </div>

    <div v-if="!personStore.activePerson" class="bg-amber-50 border border-amber-200 rounded-xl p-5 text-sm text-amber-700">
      Sélectionnez une personne dans le menu latéral.
    </div>

    <template v-else>
      <!-- Filtres -->
      <div class="flex flex-wrap gap-3 mb-6" role="group" aria-label="Filtrer les trajets">
        <FormField label="Année" :label-class="filterLabelClass" v-slot="{ id }">
          <select :id="id" v-model="selectedYear" class="trip-filter-select rounded-lg shadow-sm text-sm pl-3 pr-9 py-2">
            <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
          </select>
        </FormField>

        <FormField label="Mois" :label-class="filterLabelClass" v-slot="{ id }">
          <select :id="id" v-model="selectedMonth" class="trip-filter-select rounded-lg shadow-sm text-sm pl-3 pr-9 py-2">
            <option :value="0">Tous les mois</option>
            <option v-for="(label, i) in MONTHS" :key="i + 1" :value="i + 1">{{ label }}</option>
          </select>
        </FormField>

        <FormField label="Véhicule" :label-class="filterLabelClass" v-slot="{ id }">
          <select :id="id" v-model="selectedVehicle" class="trip-filter-select rounded-lg shadow-sm text-sm pl-3 pr-9 py-2">
            <option value="">Tous les véhicules</option>
            <option v-for="v in vehicleOptions" :key="v.key" :value="v.key">{{ v.label }}</option>
          </select>
        </FormField>
      </div>

      <!-- Chiffres de la sélection -->
      <dl v-if="!loading && filteredTrips.length" class="trip-stats">
        <div><dt>Trajets</dt><dd>{{ fmtNumber(filteredTrips.length) }}</dd></div>
        <div><dt>Distance totale</dt><dd>{{ fmtKm(totalKm) }}</dd></div>
        <div><dt>Déduction estimée</dt><dd>{{ fmt(totalDeduction) }}</dd></div>
      </dl>

      <!-- Région toujours présente : un lecteur d'écran n'annonce pas une région créée déjà remplie. -->
      <p class="sr-only" role="status">{{ loading ? 'Chargement des trajets…' : '' }}</p>

      <!-- Loading -->
      <div v-if="loading" class="flex justify-center py-20">
        <div class="w-8 h-8 border-4 border-gray-200 border-t-gray-700 rounded-full animate-spin" aria-hidden="true"></div>
      </div>

      <!-- Liste : cartes en mobile, tableau à partir de sm -->
      <div v-else-if="filteredTrips.length" class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <ul role="list" class="sm:hidden divide-y divide-gray-100" :aria-label="listLabel">
          <li v-for="(t, i) in filteredTrips" :key="i" class="px-4 py-3">
            <div class="flex items-baseline justify-between gap-3">
              <span class="text-xs text-gray-500">{{ fmtDate(t.date) }}</span>
              <span class="font-medium text-gray-900 tabular-nums whitespace-nowrap">{{ fmt(t.deduction) }}</span>
            </div>
            <p class="mt-1 text-sm text-gray-700">
              <template v-if="t.departure && t.arrival">{{ t.departure }} → {{ t.arrival }}</template>
              <span v-else class="italic text-gray-500">{{ t.description ?? '—' }}</span>
            </p>
            <p class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-gray-600">
              <span>{{ fmtKm(t.distanceKm) }}</span>
              <span>{{ vehicleLabel(t) }}</span>
              <span v-if="t.roundTrip">Aller-retour</span>
            </p>
          </li>
        </ul>
        <p class="sm:hidden px-4 py-3 border-t border-gray-200 bg-gray-50 flex items-baseline justify-between gap-3 text-sm font-semibold text-gray-900">
          <span>Total · {{ filteredTrips.length }} trajets · {{ fmtKm(totalKm) }}</span>
          <span class="font-bold tabular-nums whitespace-nowrap">{{ fmt(totalDeduction) }}</span>
        </p>

        <div class="hidden sm:block overflow-x-auto">
        <table class="w-full text-sm">
          <caption class="sr-only">{{ listLabel }}</caption>
          <thead>
            <tr class="border-b border-gray-100 bg-gray-50">
              <th scope="col" class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Date</th>
              <th scope="col" class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Trajet</th>
              <th scope="col" class="px-3 py-3 text-right text-xs font-semibold text-gray-500">Distance</th>
              <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-500">Véhicule</th>
              <th scope="col" class="px-3 py-3 text-center text-xs font-semibold text-gray-500"><abbr title="Aller-retour">A/R</abbr></th>
              <th scope="col" class="px-5 py-3 text-right text-xs font-semibold text-gray-500">Déduction</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-for="(t, i) in filteredTrips" :key="i" class="hover:bg-gray-50 transition-colors">
              <td class="px-5 py-3 text-gray-500 text-xs whitespace-nowrap">{{ fmtDate(t.date) }}</td>
              <td class="px-5 py-3 text-gray-700">
                <span v-if="t.departure && t.arrival">{{ t.departure }} → {{ t.arrival }}</span>
                <span v-else class="italic text-gray-500">{{ t.description ?? '—' }}</span>
              </td>
              <td class="px-3 py-3 text-right text-gray-600 tabular-nums whitespace-nowrap">{{ fmtKm(t.distanceKm) }}</td>
              <td class="px-3 py-3">
                <span class="text-xs font-medium bg-gray-100 text-gray-700 px-2 py-0.5 rounded-full whitespace-nowrap">
                  {{ vehicleLabel(t) }}
                </span>
              </td>
              <td class="px-3 py-3 text-center">
                <span v-if="t.roundTrip" class="text-xs font-medium bg-gray-100 text-gray-700 px-2 py-0.5 rounded-full">A/R</span>
                <span v-else class="text-gray-500 text-xs"><span aria-hidden="true">—</span><span class="sr-only">Aller simple</span></span>
              </td>
              <td class="px-5 py-3 text-right font-medium text-gray-900 tabular-nums whitespace-nowrap">
                {{ fmt(t.deduction) }}
              </td>
            </tr>
          </tbody>
          <tfoot>
            <tr class="border-t-2 border-gray-200 bg-gray-50">
              <th scope="row" colspan="2" class="px-5 py-3 text-left text-sm font-semibold text-gray-700">Total ({{ filteredTrips.length }} trajets)</th>
              <td class="px-3 py-3 text-right text-sm font-semibold text-gray-700 whitespace-nowrap">{{ fmtKm(totalKm) }}</td>
              <td colspan="2"></td>
              <td class="px-5 py-3 text-right text-sm font-bold text-gray-900 tabular-nums whitespace-nowrap">{{ fmt(totalDeduction) }}</td>
            </tr>
          </tfoot>
        </table>
        </div>
      </div>

      <div v-else-if="loadError" role="alert" class="bg-white rounded-2xl border border-gray-200 p-12 text-center text-sm text-red-700">
        Impossible de charger les trajets. <button type="button" class="underline font-medium" @click="load">Réessayer</button>
      </div>

      <div v-else class="bg-white rounded-2xl border border-gray-200 p-12 text-center text-sm text-gray-600">
        <p>{{ trips.length ? 'Aucun trajet ne correspond à ces filtres.' : `Aucun trajet enregistré en ${selectedYear}.` }}</p>
        <div v-if="trips.length && isFiltered" class="mt-4">
          <button type="button" class="quiet-button" @click="resetFilters">Afficher tous les trajets de l’année</button>
        </div>
      </div>

      <p v-if="!loading && filteredTrips.length" class="mt-3 text-xs text-gray-500">
        Distance retenue (aller-retour compris) et part de la déduction de chaque trajet, calculées selon le barème
        kilométrique {{ selectedYear }} sur le kilométrage annuel cumulé du véhicule, comme dans le récapitulatif.
        <template v-if="isFiltered">Avec un filtre, le total additionne les parts arrondies au centime.</template>
      </p>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import AppIcon from '@/components/ui/AppIcon.vue'
import FormField from '@/components/ui/FormField.vue'
import { usePersonStore } from '@/stores/personStore'
import { expenseApi } from '@/api/expenseApi'
import type { TripData } from '@/types'
import { fmtEur, fmtNumber } from '@/utils/formatting'

const MONTHS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']
const VEHICLE_NAMES: Record<TripData['vehicleType'], string> = { car: 'Voiture', motorcycle: 'Moto', moped: 'Cyclomoteur' }

const personStore = usePersonStore()
const route = useRoute()

const now = new Date().getFullYear()
const years = Array.from({ length: 6 }, (_, i) => now - i)

const selectedYear  = ref(parseInt(route.query.year as string) || now)
const selectedMonth = ref(0)
/** Clé véhicule « type|puissance|électrique », vide = tous. */
const selectedVehicle = ref('')
const loading       = ref(false)
const loadError     = ref(false)
/** Trajets du récapitulatif annuel : distance retenue et part de déduction calculées par le serveur. */
const trips         = ref<TripData[]>([])
/** Déduction annuelle exacte du serveur (la somme des parts arrondies peut s'en écarter de quelques centimes). */
const travelDeduction = ref(0)

function vehicleKey(t: TripData) {
  // La puissance n'est pas affichée pour un cyclomoteur : elle ne doit pas non plus créer deux options identiques.
  const power = t.vehicleType === 'moped' ? '' : (t.vehiclePower ?? '')
  return `${t.vehicleType}|${power}|${t.isElectric ? 1 : 0}`
}

// Cyclomoteur : pas de puissance fiscale dans le barème.
function vehicleLabel(t: TripData) {
  const power = t.vehicleType !== 'moped' && t.vehiclePower ? ` ${t.vehiclePower} CV` : ''
  return `${VEHICLE_NAMES[t.vehicleType]}${power}${t.isElectric ? ' électrique' : ''}`
}

// Les véhicules proposés sont ceux des trajets de l'année : aucune puissance n'est oubliée (8 CV, 9 CV…).
const vehicleOptions = computed(() => {
  const seen = new Map<string, { key: string; label: string; order: string }>()
  for (const t of trips.value) {
    const key = vehicleKey(t)
    if (!seen.has(key)) seen.set(key, { key, label: vehicleLabel(t), order: `${t.vehicleType}|${String(t.vehiclePower ?? 0).padStart(2, '0')}|${t.isElectric ? 1 : 0}` })
  }
  return [...seen.values()].sort((a, b) => a.order.localeCompare(b.order))
})

const filteredTrips = computed(() => trips.value.filter(t => {
  if (selectedMonth.value !== 0 && Number(t.date.slice(5, 7)) !== selectedMonth.value) return false
  if (selectedVehicle.value && vehicleKey(t) !== selectedVehicle.value) return false
  return true
}))

const totalKm = computed(() => filteredTrips.value.reduce((s, t) => s + t.distanceKm, 0))
const isFiltered = computed(() => selectedMonth.value !== 0 || selectedVehicle.value !== '')
const totalDeduction = computed(() => isFiltered.value
  ? filteredTrips.value.reduce((s, t) => s + t.deduction, 0)
  : travelDeduction.value)

const fmt = fmtEur
const fmtKm = (km: number) => `${fmtNumber(km, 1)} km`
const fmtDate = (iso: string) => new Date(`${iso}T12:00:00`).toLocaleDateString('fr-FR')
const filterLabelClass = 'block text-xs font-medium text-gray-600 mb-1'
// Nom de la liste et légende du tableau : période et filtres actifs.
const listLabel = computed(() => [
  selectedMonth.value ? `Trajets de ${MONTHS[selectedMonth.value - 1].toLowerCase()} ${selectedYear.value}` : `Trajets de ${selectedYear.value}`,
  vehicleOptions.value.find(v => v.key === selectedVehicle.value)?.label ?? '',
].filter(Boolean).join(', '))

function resetFilters() {
  selectedMonth.value = 0
  selectedVehicle.value = ''
}

let requestId = 0
async function load() {
  if (!personStore.activePerson) return
  const current = ++requestId
  loading.value = true
  loadError.value = false
  try {
    const summary = await expenseApi.getSummary(personStore.activePerson.id, selectedYear.value)
    if (current === requestId) {
      trips.value = summary.travel.trips
      travelDeduction.value = summary.travel.deduction
      // Un véhicule absent de la nouvelle année ne doit pas laisser un filtre vide.
      if (selectedVehicle.value && !trips.value.some(t => vehicleKey(t) === selectedVehicle.value)) selectedVehicle.value = ''
    }
  } catch {
    // Sans trajets, le filtre véhicule n'aurait plus d'option correspondante.
    if (current === requestId) { trips.value = []; selectedVehicle.value = ''; loadError.value = true }
  } finally {
    if (current === requestId) loading.value = false
  }
}

// Un seul chargement par personne et par année : on suit l'identifiant de la personne, pas l'objet,
// que le store remplace à chaque rafraîchissement de la liste des profils.
watch([() => personStore.activePerson?.id, selectedYear], load, { immediate: true })
</script>
