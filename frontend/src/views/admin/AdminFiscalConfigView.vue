<template>
  <div class="workspace-page admin-workspace">
    <AdminSectionNav />
    <div class="workspace-title"><div><span class="eyebrow">PARAMÈTRES ANNUELS</span><h1>Les bons repères pour chaque année.</h1><p>Télétravail et repas : gérez les montants utilisés dans les calculs.</p></div></div>

    <p v-if="loading" role="status" class="text-gray-600 text-sm">Chargement des paramètres…</p>

    <div v-else-if="loadError" role="alert" class="bg-white rounded-2xl border border-gray-200 p-6 text-sm text-red-700">
      {{ loadError }} <button type="button" class="quiet-button ml-2" @click="init">Réessayer</button>
    </div>

    <div v-else class="space-y-3">
      <div class="fiscal-columns" aria-hidden="true">
        <span>Année</span>
        <span>Télétravail (€ par jour)</span>
        <span>Repas à domicile (€ par repas)</span>
        <span></span>
        <span></span>
      </div>

      <form
        v-for="row in rows" :key="row.year"
        class="fiscal-year-row"
        :aria-label="`Paramètres ${row.year}`"
        @submit.prevent="save(row)"
      >
        <span class="text-gray-900 font-semibold">{{ row.year }}</span>

        <div class="fiscal-field flex items-center gap-2">
          <label :for="`teletravail-${row.year}`" class="fiscal-field-label">Télétravail (€ par jour)</label>
          <input
            :id="`teletravail-${row.year}`" :aria-label="`Télétravail (€ par jour), ${row.year}`"
            v-model.number="row.draftAllowance" @input="row.message = ''"
            type="number" step="0.01" min="0" inputmode="decimal"
            class="admin-input w-24"
          />
          <span class="text-gray-600 text-xs" aria-hidden="true">€/jour</span>
        </div>

        <div class="fiscal-field flex items-center gap-2">
          <label :for="`repas-${row.year}`" class="fiscal-field-label">Repas à domicile (€ par repas)</label>
          <input
            :id="`repas-${row.year}`" :aria-label="`Repas à domicile (€ par repas), ${row.year}`"
            v-model.number="row.draftMeal" @input="row.message = ''"
            type="number" step="0.01" min="0" inputmode="decimal"
            class="admin-input w-24"
          />
          <span class="text-gray-600 text-xs" aria-hidden="true">€/repas</span>
        </div>

        <button type="submit" :disabled="row.saving || !isDirty(row)" class="primary-action">
          {{ row.saving ? 'Enregistrement…' : 'Enregistrer' }}
        </button>

        <!-- Résultat annoncé et conservé jusqu'à la prochaine saisie. -->
        <span role="status" :class="['fiscal-row-status text-xs', row.error ? 'text-red-700' : 'text-emerald-800']">{{ row.message }}</span>
      </form>

      <form class="bg-white border border-dashed border-gray-300 rounded-xl px-5 py-4" aria-labelledby="ajout-annee-titre" @submit.prevent="addYear">
        <h2 id="ajout-annee-titre" class="text-xs text-gray-600 font-medium mb-3 uppercase tracking-wider">Ajouter une année</h2>
        <div class="flex items-end gap-3 flex-wrap">
          <FormField label="Année" :label-class="addLabelClass" v-slot="{ id }">
            <input :id="id" v-model.number="newYear" type="number" min="2020" max="2099" required class="admin-input w-24" />
          </FormField>
          <FormField label="Télétravail (€ par jour)" :label-class="addLabelClass" v-slot="{ id }">
            <input :id="id" v-model.number="newAllowance" type="number" step="0.01" min="0" inputmode="decimal" required class="admin-input w-36" />
          </FormField>
          <FormField label="Repas à domicile (€ par repas)" :label-class="addLabelClass" v-slot="{ id }">
            <input :id="id" v-model.number="newMealValue" type="number" step="0.01" min="0" inputmode="decimal" required class="admin-input w-36" />
          </FormField>
          <button type="submit" :disabled="!newYear || !newAllowance || !newMealValue || adding" class="primary-action">
            {{ adding ? 'Ajout…' : 'Ajouter' }}
          </button>
        </div>
        <p role="alert" class="text-xs text-red-700 mt-2 empty:hidden">{{ addError }}</p>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import AdminSectionNav from '@/components/ui/AdminSectionNav.vue'
import FormField from '@/components/ui/FormField.vue'
import { ref, onMounted } from 'vue'
import { adminApi, type FiscalConfig } from '@/api/adminApi'
import { extractApiError } from '@/utils/apiError'

interface Row {
  year: number
  draftAllowance: number
  savedAllowance: number
  draftMeal: number
  savedMeal: number
  saving: boolean
  /** Dernier résultat d'enregistrement de la ligne (succès ou erreur). */
  message: string
  error: boolean
}

const addLabelClass = 'block text-xs text-gray-600 mb-1'

const loading = ref(true)
const loadError = ref('')
const rows = ref<Row[]>([])
const newYear = ref<number | null>(null)
const newAllowance = ref<number | null>(null)
const newMealValue = ref<number | null>(null)
const adding = ref(false)
const addError = ref('')

function toRow(c: FiscalConfig, message = ''): Row {
  return {
    year: c.year,
    draftAllowance: c.remoteWorkDailyAllowance,
    savedAllowance: c.remoteWorkDailyAllowance,
    draftMeal: c.homeMealValue,
    savedMeal: c.homeMealValue,
    saving: false,
    message,
    error: false,
  }
}

const isDirty = (row: Row) => row.draftAllowance !== row.savedAllowance || row.draftMeal !== row.savedMeal

async function init() {
  loading.value = true
  loadError.value = ''
  try {
    rows.value = (await adminApi.listFiscalConfigs()).map(c => toRow(c))
  } catch (e) {
    loadError.value = extractApiError(e, 'Impossible de charger les paramètres fiscaux.')
  } finally {
    loading.value = false
  }
}

async function save(row: Row) {
  // Valeurs envoyées figées : une saisie faite pendant l'enregistrement reste « à enregistrer ».
  const allowance = row.draftAllowance
  const meal = row.draftMeal
  if (!isAmount(allowance) || !isAmount(meal)) {
    row.error = true
    row.message = `Saisissez les deux montants de ${row.year} (0 ou plus).`
    return
  }
  row.saving = true
  row.message = ''
  row.error = false
  try {
    await adminApi.upsertFiscalConfig(row.year, allowance, meal)
    row.savedAllowance = allowance
    row.savedMeal = meal
    row.message = `${row.year} enregistré.`
  } catch (e) {
    row.error = true
    row.message = extractApiError(e, `${row.year} n’a pas pu être enregistré.`)
  } finally {
    row.saving = false
  }
}

// Un champ number vidé donne '' avec v-model.number : le serveur répondrait par une erreur en anglais.
const isAmount = (value: unknown): value is number => typeof value === 'number' && Number.isFinite(value) && value >= 0

async function addYear() {
  if (!newYear.value || !newAllowance.value || !newMealValue.value) return
  if (rows.value.some(r => r.year === newYear.value)) {
    addError.value = 'Cette année existe déjà.'
    return
  }
  addError.value = ''
  adding.value = true
  try {
    const config = await adminApi.upsertFiscalConfig(newYear.value, newAllowance.value, newMealValue.value)
    rows.value.unshift(toRow(config, `${config.year} ajouté.`))
    newYear.value = null
    newAllowance.value = null
    newMealValue.value = null
  } catch (e) {
    addError.value = extractApiError(e, 'L’année n’a pas pu être ajoutée.')
  } finally {
    adding.value = false
  }
}

onMounted(init)
</script>
