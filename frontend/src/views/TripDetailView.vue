<template>
  <div class="workspace-page trips-workspace">
    <!-- Header -->
    <div class="workspace-title flex items-center gap-3 mb-6">
      <router-link to="/summary" class="text-gray-400 hover:text-gray-600 text-lg leading-none">←</router-link>
      <h2 class="text-xl font-semibold text-gray-900">Détail des trajets</h2>
      <span v-if="personStore.activePerson" class="text-sm text-gray-400">— {{ personStore.activePerson.fullName }}</span>
    </div>

    <div v-if="!personStore.activePerson" class="bg-amber-50 border border-amber-200 rounded-xl p-5 text-sm text-amber-700">
      Sélectionnez une personne dans le menu latéral.
    </div>

    <template v-else>
      <!-- Filtres -->
      <div class="flex flex-wrap gap-3 mb-6">
        <select v-model="selectedYear"
          class="trip-filter-select rounded-lg border-gray-300 shadow-sm text-sm px-3 py-2">
          <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
        </select>

        <select v-model="selectedMonth"
          class="trip-filter-select rounded-lg border-gray-300 shadow-sm text-sm px-3 py-2">
          <option :value="0">Tous les mois</option>
          <option v-for="(label, i) in MONTHS" :key="i + 1" :value="i + 1">{{ label }}</option>
        </select>

        <select v-model="selectedCv"
          class="trip-filter-select rounded-lg border-gray-300 shadow-sm text-sm px-3 py-2">
          <option :value="0">Toutes puissances</option>
          <option v-for="cv in [3, 4, 5, 6, 7]" :key="cv" :value="cv">{{ cv }} CV</option>
        </select>
      </div>

      <!-- Stats rapides -->
      <div class="grid grid-cols-3 gap-4 mb-6" v-if="filteredTrips.length">
        <div class="bg-blue-50 rounded-2xl p-4 border border-blue-100">
          <p class="text-xs text-blue-500 font-medium uppercase tracking-wide mb-1">Trajets</p>
          <p class="text-2xl font-bold text-blue-700">{{ filteredTrips.length }}</p>
        </div>
        <div class="bg-blue-50 rounded-2xl p-4 border border-blue-100">
          <p class="text-xs text-blue-500 font-medium uppercase tracking-wide mb-1">Distance totale</p>
          <p class="text-2xl font-bold text-blue-700">{{ fmtKm(totalKm) }}</p>
        </div>
        <div class="bg-indigo-50 rounded-2xl p-4 border border-indigo-100">
          <p class="text-xs text-indigo-500 font-medium uppercase tracking-wide mb-1">Déduction estimée</p>
          <p class="text-2xl font-bold text-indigo-700">{{ fmt(totalDeduction) }}</p>
        </div>
      </div>

      <!-- Loading -->
      <div v-if="loading" class="flex justify-center py-20">
        <div class="w-8 h-8 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
      </div>

      <!-- Tableau -->
      <div v-else-if="filteredTrips.length" class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-100 bg-gray-50">
              <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Date</th>
              <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Trajet</th>
              <th class="px-3 py-3 text-right text-xs font-semibold text-gray-500">Distance</th>
              <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500">CV</th>
              <th class="px-3 py-3 text-center text-xs font-semibold text-gray-500">A/R</th>
              <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500">Déduction</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-for="(t, i) in filteredTrips" :key="i" class="hover:bg-gray-50 transition-colors">
              <td class="px-5 py-3 text-gray-400 text-xs whitespace-nowrap">{{ fmtDate(t.date) }}</td>
              <td class="px-5 py-3 text-gray-700">
                <span v-if="t.departure && t.arrival">{{ t.departure }} → {{ t.arrival }}</span>
                <span v-else class="italic text-gray-400">{{ t.description ?? '—' }}</span>
              </td>
              <td class="px-3 py-3 text-right text-gray-600 whitespace-nowrap">{{ fmtKm(t.distanceKm) }}</td>
              <td class="px-3 py-3 text-center">
                <span class="text-xs font-medium bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full">
                  {{ t.vehiclePower ?? '—' }} CV
                </span>
              </td>
              <td class="px-3 py-3 text-center">
                <span v-if="t.roundTrip" class="text-xs font-medium bg-blue-50 text-blue-600 px-2 py-0.5 rounded-full">A/R</span>
                <span v-else class="text-gray-300 text-xs">—</span>
              </td>
              <td class="px-5 py-3 text-right font-medium text-indigo-600 whitespace-nowrap">
                {{ fmt(t.deduction) }}
              </td>
            </tr>
          </tbody>
          <tfoot>
            <tr class="border-t-2 border-gray-200 bg-indigo-50">
              <td colspan="2" class="px-5 py-3 text-sm font-semibold text-gray-700">Total ({{ filteredTrips.length }} trajets)</td>
              <td class="px-3 py-3 text-right text-sm font-semibold text-gray-700">{{ fmtKm(totalKm) }}</td>
              <td colspan="2"></td>
              <td class="px-5 py-3 text-right text-sm font-bold text-indigo-700">{{ fmt(totalDeduction) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>

      <div v-else-if="loadError" role="alert" class="bg-white rounded-2xl border border-gray-200 p-12 text-center text-sm text-red-700">
        Impossible de charger les trajets. <button type="button" class="underline font-medium" @click="load">Réessayer</button>
      </div>

      <div v-else class="bg-white rounded-2xl border border-gray-200 p-12 text-center text-gray-500">
        Aucun trajet trouvé pour cette période.
      </div>

      <p v-if="filteredTrips.length" class="mt-3 text-xs text-gray-500">
        Distance retenue (aller-retour compris) et part de la déduction de chaque trajet, calculées selon le barème
        kilométrique {{ selectedYear }} sur le kilométrage annuel cumulé du véhicule, comme dans le récapitulatif.
        <template v-if="isFiltered">Avec un filtre, le total additionne les parts arrondies au centime.</template>
      </p>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import { usePersonStore } from '@/stores/personStore'
import { expenseApi } from '@/api/expenseApi'
import type { TripData } from '@/types'
import { fmtEur, fmtNumber } from '@/utils/formatting'

const MONTHS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']

const personStore = usePersonStore()
const route = useRoute()

const now = new Date().getFullYear()
const years = Array.from({ length: 6 }, (_, i) => now - i)

const selectedYear  = ref(parseInt(route.query.year as string) || now)
const selectedMonth = ref(0)
const selectedCv    = ref(0)
const loading       = ref(false)
const loadError     = ref(false)
/** Trajets du récapitulatif annuel : distance retenue et part de déduction calculées par le serveur. */
const trips         = ref<TripData[]>([])
/** Déduction annuelle exacte du serveur (la somme des parts arrondies peut s'en écarter de quelques centimes). */
const travelDeduction = ref(0)

const filteredTrips = computed(() => {
  return trips.value.filter(t => {
    if (selectedMonth.value !== 0) {
      const month = new Date(t.date).getMonth() + 1
      if (month !== selectedMonth.value) return false
    }
    if (selectedCv.value !== 0 && t.vehiclePower !== selectedCv.value) return false
    return true
  })
})

const totalKm = computed(() => filteredTrips.value.reduce((s, t) => s + t.distanceKm, 0))
const isFiltered = computed(() => selectedMonth.value !== 0 || selectedCv.value !== 0)
const totalDeduction = computed(() => isFiltered.value
  ? filteredTrips.value.reduce((s, t) => s + t.deduction, 0)
  : travelDeduction.value)

const fmt = fmtEur
const fmtKm = (km: number) => `${fmtNumber(km, 1)} km`
const fmtDate = (iso: string) => new Date(`${iso}T12:00:00`).toLocaleDateString('fr-FR')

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
    }
  } catch {
    if (current === requestId) { trips.value = []; loadError.value = true }
  } finally {
    if (current === requestId) loading.value = false
  }
}

watch(() => personStore.activePerson, load)
watch(selectedYear, load)
onMounted(load)
</script>
