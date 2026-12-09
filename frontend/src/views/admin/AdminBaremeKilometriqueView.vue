<template>
  <div class="workspace-page admin-workspace">
    <AdminSectionNav />
    <div class="workspace-title"><div><span class="eyebrow">DÉPLACEMENTS PROFESSIONNELS</span><h1>Un barème pour chaque trajet.</h1><p>Retrouvez les taux par année, véhicule et puissance fiscale.</p></div></div>

    <p v-if="loading" role="status" class="text-gray-600 text-sm">Chargement des barèmes…</p>

    <div v-else-if="loadError" role="alert" class="bg-white rounded-2xl border border-gray-200 p-6 text-sm text-red-700">
      {{ loadError }} <button type="button" class="quiet-button ml-2" @click="init">Réessayer</button>
    </div>

    <div v-else class="space-y-3">
      <section v-for="row in rows" :key="row.year" class="rate-year-card" :aria-labelledby="`bareme-${row.year}`">
        <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-3">
          <h2 :id="`bareme-${row.year}`" class="text-gray-900 font-semibold text-lg">Barème {{ row.year }}</h2>
          <div class="flex items-center gap-3">
            <span role="status" :class="['text-xs', row.error ? 'text-red-700' : 'text-emerald-800']">{{ row.message }}</span>
            <button
              type="button" class="quiet-button"
              @click="row.open = !row.open"
              :aria-expanded="row.open" :aria-controls="`editeur-${row.year}`"
            >
              {{ row.open ? 'Fermer' : 'Modifier' }}<span class="sr-only"> le barème {{ row.year }}</span>
            </button>
          </div>
        </div>

        <form v-if="row.open" :id="`editeur-${row.year}`" class="border-t border-gray-200 px-5 py-5 space-y-6" @submit.prevent="save(row)" @input="row.message = ''">
          <!-- Chaque tableau défile seul (DESIGN.md) ; le bouton Enregistrer reste hors de la zone qui défile. -->
          <div v-for="group in groups" :key="group.key" class="rate-table-scroll" tabindex="0" role="region" :aria-labelledby="`${group.key}-${row.year}`">
            <table class="rate-table">
              <caption :id="`${group.key}-${row.year}`">{{ group.title }}</caption>
              <thead>
                <tr>
                  <th scope="col">{{ group.rowHeader }}</th>
                  <th v-for="col in group.columns" :key="col.field" scope="col">{{ col.label }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="line in group.lines" :key="line.key">
                  <th scope="row">{{ line.label }}</th>
                  <td v-for="col in group.columns" :key="col.field">
                    <!-- Nom du champ = ligne + colonne, ex. « Voitures 5 CV, jusqu’à 5 000 km (€/km) ». -->
                    <input
                      v-model.number="tranche(row, group.key, line.key)[col.field]"
                      type="number" :step="col.step" min="0" inputmode="decimal"
                      :aria-label="`${group.title} ${line.label}, ${col.label}`"
                      class="admin-input w-full"
                    />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <FormField
            label="Majoration des véhicules électriques"
            hint="Coefficient appliqué au barème : 1,20 = +20 %."
            label-class="block text-sm text-gray-700 font-medium mb-1"
            v-slot="{ id, describedBy }"
          >
            <input :id="id" :aria-describedby="describedBy" v-model.number="row.draft.electricMultiplier" type="number" step="0.01" min="1" inputmode="decimal" class="admin-input w-28" />
          </FormField>

          <div class="flex justify-end pt-4 border-t border-gray-200">
            <button type="submit" :disabled="row.saving" class="primary-action">
              {{ row.saving ? 'Enregistrement…' : `Enregistrer le barème ${row.year}` }}
            </button>
          </div>
        </form>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import AdminSectionNav from '@/components/ui/AdminSectionNav.vue'
import FormField from '@/components/ui/FormField.vue'
import { ref, onMounted } from 'vue'
import { adminApi, type BaremeKilometrique, type BaremeRates, type TrancheTaux } from '@/api/adminApi'
import { extractApiError } from '@/utils/apiError'

type GroupKey = 'car' | 'motorcycle' | 'moped'

interface Column { field: keyof TrancheTaux; label: string; step: string }
interface Group { key: GroupKey; title: string; rowHeader: string; columns: Column[]; lines: { key: number; label: string }[] }

const carColumns: Column[] = [
  { field: 'rate1', label: 'Jusqu’à 5 000 km (€/km)', step: '0.001' },
  { field: 'rate2', label: '5 001 à 20 000 km (€/km)', step: '0.001' },
  { field: 'fixed2', label: '5 001 à 20 000 km, forfait (€)', step: '1' },
  { field: 'rate3', label: 'Au-delà de 20 000 km (€/km)', step: '0.001' },
]
const twoWheelColumns: Column[] = [
  { field: 'rate1', label: 'Jusqu’à 3 000 km (€/km)', step: '0.001' },
  { field: 'rate2', label: '3 001 à 6 000 km (€/km)', step: '0.001' },
  { field: 'fixed2', label: '3 001 à 6 000 km, forfait (€)', step: '1' },
  { field: 'rate3', label: 'Au-delà de 6 000 km (€/km)', step: '0.001' },
]

const groups: Group[] = [
  {
    key: 'car', title: 'Voitures (thermiques, hybrides, hydrogène)', rowHeader: 'Puissance', columns: carColumns,
    lines: [3, 4, 5, 6, 7].map(cv => ({ key: cv, label: cv === 7 ? '7 CV et plus' : cv === 3 ? '3 CV et moins' : `${cv} CV` })),
  },
  {
    key: 'motorcycle', title: 'Motocyclettes', rowHeader: 'Puissance', columns: twoWheelColumns,
    lines: [{ key: 1, label: '1 ou 2 CV' }, { key: 3, label: '3 à 5 CV' }, { key: 6, label: 'Plus de 5 CV' }],
  },
  {
    key: 'moped', title: 'Cyclomoteurs', rowHeader: 'Véhicule', columns: twoWheelColumns,
    lines: [{ key: 0, label: 'Cyclomoteur' }],
  },
]

interface Row {
  year: number
  draft: BaremeRates
  open: boolean
  saving: boolean
  message: string
  error: boolean
}

const loading = ref(true)
const loadError = ref('')
const rows = ref<Row[]>([])

function tranche(row: Row, group: GroupKey, key: number): TrancheTaux {
  return group === 'moped' ? row.draft.moped : row.draft[group][key]
}

function cloneRates(rates: BaremeRates): BaremeRates {
  return JSON.parse(JSON.stringify(rates))
}

async function init() {
  loading.value = true
  loadError.value = ''
  try {
    const baremes = await adminApi.listBaremes()
    rows.value = baremes.map((b: BaremeKilometrique) => ({
      year: b.year,
      draft: cloneRates(b.rates),
      open: false,
      saving: false,
      message: '',
      error: false,
    }))
  } catch (e) {
    loadError.value = extractApiError(e, 'Impossible de charger les barèmes kilométriques.')
  } finally {
    loading.value = false
  }
}

// Un champ number vidé donne '' avec v-model.number : le serveur répondrait par une erreur générique.
function hasEmptyRate(value: unknown): boolean {
  if (value === '' || (typeof value === 'number' && !Number.isFinite(value))) return true
  return typeof value === 'object' && value !== null && Object.values(value).some(hasEmptyRate)
}

async function save(row: Row) {
  if (hasEmptyRate(row.draft)) {
    row.error = true
    row.message = `Barème ${row.year} : remplissez toutes les cases avant d’enregistrer.`
    return
  }
  row.saving = true
  row.message = ''
  row.error = false
  try {
    await adminApi.upsertBareme(row.year, row.draft)
    // Message conservé jusqu'à la prochaine saisie (avant : « ✓ Enregistré » effacé au bout de 2 s).
    row.message = `Barème ${row.year} enregistré.`
  } catch (e) {
    row.error = true
    row.message = extractApiError(e, `Le barème ${row.year} n’a pas pu être enregistré.`)
  } finally {
    row.saving = false
  }
}

onMounted(init)
</script>
