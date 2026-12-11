<template>
  <BaseModal max-width="wide" @close="$emit('close')">
    <template #title>{{ expense && !editing ? 'Détail' : expense ? 'Modifier' : 'Déclarer un frais' }}</template>
    <template #subtitle>{{ formattedDate }}</template>

    <!-- Detail view -->
    <div v-if="expense && !editing" class="space-y-1">
        <div class="flex items-center gap-2 mb-4">
          <span :class="['px-3 py-1 rounded-full text-sm font-medium', badgeClass(expense.type)]">
            {{ expenseIcon(expense.type) }} {{ expense.typeLabel }}
          </span>
        </div>
        <template v-if="expense.type === 'travel'">
          <InfoRow label="Type de véhicule" :value="vehicleTypeLabel((expense as TravelExpense).vehicleType)" />
          <InfoRow label="Départ" :value="(expense as TravelExpense).departure ?? '—'" />
          <InfoRow label="Arrivée" :value="(expense as TravelExpense).arrival ?? '—'" />
          <InfoRow label="Distance" :value="`${(expense as TravelExpense).distanceKm} km${(expense as TravelExpense).roundTrip ? ' × 2 (A/R)' : ''}`" />
          <InfoRow v-if="(expense as TravelExpense).vehicleType !== 'moped'" label="Puissance" :value="`${(expense as TravelExpense).vehiclePower} CV`" />
          <InfoRow v-if="(expense as TravelExpense).vehicleType === 'car'" label="Électrique" :value="(expense as TravelExpense).isElectric ? 'Oui (+20 %)' : 'Non'" />
          <InfoRow label="Aller-retour" :value="(expense as TravelExpense).roundTrip ? 'Oui' : 'Non'" />
        </template>
        <template v-else-if="expense.type === 'toll'">
          <InfoRow label="Départ" :value="(expense as TollExpense).departure ?? '—'" />
          <InfoRow label="Arrivée" :value="(expense as TollExpense).arrival ?? '—'" />
          <InfoRow label="Montant" :value="`${fmtEur((expense as TollExpense).tollAmount)}`" />
        </template>
        <template v-else-if="expense.type === 'meal'">
          <InfoRow label="Montant du repas" :value="`${fmtEur((expense as MealExpense).mealAmount)}`" />
          <InfoRow label="Valeur repas domicile" :value="`− ${fmtEur((expense as MealExpense).homeMealValue)}`" />
          <InfoRow label="Montant déductible" :value="`${fmtEur(expense.amount)}`" />
        </template>
        <template v-else-if="expense.type === 'parking'">
          <InfoRow label="Lieu" :value="(expense as ParkingExpense).location ?? '—'" />
          <InfoRow label="Montant" :value="`${fmtEur((expense as ParkingExpense).parkingAmount)}`" />
          <div class="flex items-center gap-3 py-1">
            <span class="text-sm text-gray-500 w-32 shrink-0">Justificatif</span>
            <template v-if="(expense as ParkingExpense).receiptFilename">
              <button @click="viewReceipt(expense.id)" class="text-sm text-indigo-600 hover:underline flex items-center gap-1">
                <span aria-hidden="true">📎</span>{{ (expense as ParkingExpense).receiptFilename }}
              </button>
              <button type="button" @click="removeReceipt(expense.id)" aria-label="Supprimer le justificatif" class="text-xs text-red-600 hover:text-red-700 ml-auto">Supprimer</button>
            </template>
            <template v-else>
              <label class="has-focus-ring rounded cursor-pointer text-sm text-indigo-600 hover:text-indigo-800 flex items-center gap-1">
                <span aria-hidden="true">📎</span>Attacher un justificatif
                <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp" class="sr-only" @change="(e) => attachReceiptToExisting(expense!.id, e)" />
              </label>
            </template>
          </div>
        </template>
        <template v-else-if="expense.type === 'remote_work'">
          <InfoRow label="Indemnité" :value="`${fmtEur(expense.amount)}`" />
        </template>
        <div v-if="expense.type !== 'parking' && (expense.receiptFilename || acceptsReceipt(expense))" class="flex items-center gap-3 py-1">
          <span class="text-sm text-gray-500 w-32 shrink-0">Justificatif</span>
          <template v-if="expense.receiptFilename">
            <button @click="viewReceipt(expense.id)" class="text-sm text-indigo-600 hover:underline flex items-center gap-1">
              <span aria-hidden="true">📎</span>{{ expense.receiptFilename }}
            </button>
            <button type="button" @click="removeReceipt(expense.id)" aria-label="Supprimer le justificatif" class="text-xs text-red-600 hover:text-red-700 ml-auto">Supprimer</button>
          </template>
          <template v-else>
            <label class="has-focus-ring rounded cursor-pointer text-sm text-indigo-600 hover:text-indigo-800 flex items-center gap-1">
              <span aria-hidden="true">📎</span>Attacher un justificatif
              <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp" class="sr-only" @change="(e) => attachReceiptToExisting(expense!.id, e)" />
            </label>
          </template>
        </div>
        <InfoRow v-if="expense.description" label="Description" :value="expense.description" />
        <div v-if="expense.seriesId" class="series-note">
          <span>Fait partie d'une copie de journée</span>
          <button type="button" :disabled="deletingSeries" @click="showSeriesConfirm = true">Supprimer toute la série</button>
        </div>
        <ConfirmModal
          v-if="showSeriesConfirm"
          title="Supprimer toute la série ?"
          message="Les frais qui ont un justificatif seront conservés."
          confirm-label="Supprimer"
          cancel-label="Annuler"
          variant="danger"
          icon
          @confirm="deleteSeries"
          @cancel="showSeriesConfirm = false"
        />
        <div class="flex gap-3 pt-4">
          <button @click="startEdit" class="flex-1 px-4 py-2 bg-indigo-50 border border-indigo-100 rounded-lg text-sm font-medium text-indigo-600 hover:bg-indigo-100">Modifier</button>
          <button @click="$emit('duplicate', expense)" class="flex-1 px-4 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100">Dupliquer</button>
          <button @click="confirmDelete" class="flex-1 px-4 py-2 bg-red-50 border border-red-100 rounded-lg text-sm font-medium text-red-600 hover:bg-red-100">Supprimer</button>
        </div>
      </div>

      <!-- Form -->
      <div v-else class="expense-composer space-y-5">

        <!-- Active person indicator with favorite toggle -->
        <div v-if="personStore.activePerson" class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-gray-50 border border-gray-200">
          <div class="w-7 h-7 rounded-lg bg-indigo-100 flex items-center justify-center text-xs font-bold text-indigo-600 shrink-0">
            {{ personInitials }}
          </div>
          <span class="text-sm font-medium text-gray-800 flex-1 truncate">{{ personStore.activePerson.fullName }}</span>
          <button
            type="button"
            @click="togglePersonFavorite"
            :aria-label="`${personStore.activePerson.fullName} en profil favori`"
            :aria-pressed="personStore.activePerson.favorite"
            :title="personStore.activePerson.favorite ? 'Retirer des favoris' : 'Ajouter aux favoris'"
            :class="['text-xl leading-none transition-colors', personStore.activePerson.favorite ? 'text-yellow-400 hover:text-yellow-500' : 'text-gray-300 hover:text-yellow-300']"
          ><span aria-hidden="true">★</span></button>
        </div>

        <div class="expense-form-layout">
        <aside v-if="!expense" class="expense-type-panel">
          <p :id="`${uid}-type`" class="block text-sm font-medium text-gray-700 mb-2"><span class="step-index">01</span> Quel type de frais ?</p>
          <div class="expense-type-list" role="group" :aria-labelledby="`${uid}-type`">
            <button v-for="t in expenseTypes" :key="t.value" type="button" @click="form.type = t.value" :aria-pressed="form.type === t.value"
              :class="['expense-type-option',
                form.type === t.value ? t.activeClass : 'border-gray-200 text-gray-600 hover:border-gray-300']">
              <AppIcon :name="expenseIconName(t.value)" /><span>{{ t.label }}<small>{{ typeDescriptions[t.value] }}</small></span><span v-if="form.type === t.value" class="ml-auto" aria-hidden="true">✓</span>
            </button>
          </div>
        </aside>
        <div class="expense-fields space-y-5">
        <h3 class="form-section-title"><span class="step-index">{{ expense ? '01' : '02' }}</span> Les détails de votre frais</h3>
        <template v-if="form.type === 'travel'">
          <div>
            <p :id="`${uid}-vehicle`" class="block text-sm font-medium text-gray-700 mb-2">Type de véhicule</p>
            <div class="grid grid-cols-3 gap-2" role="group" :aria-labelledby="`${uid}-vehicle`">
              <button v-for="v in vehicleTypes" :key="v.value" type="button" :aria-pressed="form.vehicleType === v.value" @click="form.vehicleType = v.value"
                :class="['flex flex-col items-center gap-1 p-2.5 rounded-xl border-2 text-xs font-medium transition-all',
                  form.vehicleType === v.value ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-gray-200 text-gray-600 hover:border-gray-300']">
                <span class="text-lg" aria-hidden="true">{{ v.icon }}</span>{{ v.label }}<span v-if="form.vehicleType === v.value" aria-hidden="true">✓</span>
              </button>
            </div>
          </div>

          <!-- Favorite routes -->
          <div v-if="!expense && favorites.length" class="space-y-1.5">
            <p :id="`${uid}-favorites`" class="block text-xs font-medium text-gray-500 uppercase tracking-wide">Trajets favoris</p>
            <div class="flex flex-wrap gap-2" role="group" :aria-labelledby="`${uid}-favorites`">
              <div v-for="fav in favorites" :key="fav.id" class="flex items-center">
                <button
                  type="button"
                  @click="applyFavorite(fav)"
                  class="flex items-center gap-1.5 pl-2.5 pr-1.5 py-1 rounded-l-full border-2 border-indigo-200 bg-indigo-50 text-xs font-medium text-indigo-700 hover:bg-indigo-100 transition-colors"
                >
                  <span aria-hidden="true">⭐</span>
                  <span>{{ fav.name }}</span>
                </button>
                <button
                  type="button"
                  :aria-label="`Supprimer le favori ${fav.name}`"
                  @click="removeFavorite(fav.id)"
                  class="px-1.5 py-1 rounded-r-full border-2 border-l-0 border-indigo-200 bg-indigo-50 text-gray-400 hover:text-red-500 hover:bg-red-50 hover:border-red-200 transition-colors text-xs leading-none"
                  title="Supprimer ce favori"
                ><span aria-hidden="true">×</span></button>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <FormField label="Départ" label-class="block text-sm font-medium text-gray-700 mb-1.5" v-slot="{ id }">
              <AddressAutocompleteInput
                :id="id"
                list-label="Adresses de départ proposées"
                v-model="form.departure"
                placeholder="Adresse de départ"
                @select="onDepartureSelect"
                @update:modelValue="departureCoords = null"
              />
            </FormField>
            <FormField label="Arrivée" label-class="block text-sm font-medium text-gray-700 mb-1.5" v-slot="{ id }">
              <AddressAutocompleteInput
                :id="id"
                list-label="Adresses d'arrivée proposées"
                v-model="form.arrival"
                placeholder="Adresse d'arrivée"
                @select="onArrivalSelect"
                @update:modelValue="arrivalCoords = null"
              />
            </FormField>
          </div>

          <div class="flex items-center gap-2">
            <button
              type="button"
              @click="calcDistance"
              :disabled="calculating || !form.departure || !form.arrival"
              class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-300 bg-gray-50 text-xs font-medium text-gray-600 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
            >
              <span v-if="calculating" class="animate-spin inline-block" aria-hidden="true">⟳</span>
              <span v-else aria-hidden="true">📍</span>
              {{ calculating ? 'Calcul en cours…' : 'Calculer la distance' }}
            </button>
            <p role="status" class="text-xs text-red-600">{{ calcError }}</p>
          </div>

          <div :class="['grid gap-4', form.vehicleType !== 'moped' ? 'grid-cols-2' : 'grid-cols-1']">
            <FormField label="Distance (km)" label-class="block text-sm font-medium text-gray-700 mb-1.5" v-slot="{ id }">
              <input :id="id" v-model.number="form.distanceKm" type="number" min="0" step="0.1" class="w-full rounded-lg border-gray-300 shadow-sm text-sm" placeholder="0" />
            </FormField>
            <FormField v-if="form.vehicleType !== 'moped'" label="Puissance fiscale (CV)" label-class="block text-sm font-medium text-gray-700 mb-1.5" v-slot="{ id }">
              <input :id="id" v-model.number="form.vehiclePower" type="number" min="1" max="20" class="w-full rounded-lg border-gray-300 shadow-sm text-sm" placeholder="ex : 5" />
            </FormField>
          </div>

          <ToggleField
            label="Aller-retour"
            description="La distance saisie sera multipliée par 2"
            v-model="form.roundTrip"
          />

          <ToggleField
            v-if="form.vehicleType === 'car'"
            label="Véhicule électrique"
            description="Majoration de +20 % sur l'indemnité calculée"
            v-model="form.isElectric"
            active-color="bg-emerald-600"
          />

          <!-- Save as favorite -->
          <div v-if="form.departure && form.arrival && !showSaveFavorite">
            <button type="button" @click="openSaveFavorite" class="text-xs text-indigo-600 hover:text-indigo-700 flex items-center gap-1">
              <span aria-hidden="true">⭐</span> Sauvegarder ce trajet en favori
            </button>
          </div>
          <div v-if="showSaveFavorite" class="flex gap-2 items-center">
            <input
              ref="favoriteNameInput"
              v-model="favoriteName"
              type="text"
              aria-label="Nom du favori"
              class="flex-1 rounded-lg border-gray-300 shadow-sm text-sm"
              placeholder="Nom du favori (ex : Domicile → Bureau)"
              @keydown.enter.prevent="confirmSaveFavorite"
              @keydown.escape.prevent="showSaveFavorite = false"
            />
            <button type="button" @click="confirmSaveFavorite" class="px-3 py-1.5 bg-indigo-600 text-white rounded-lg text-xs font-medium hover:bg-indigo-700">Sauvegarder</button>
            <button type="button" aria-label="Annuler l'enregistrement du favori" @click="showSaveFavorite = false" class="px-2 py-1.5 border border-gray-200 rounded-lg text-xs text-gray-600 hover:bg-gray-50"><span aria-hidden="true">✕</span></button>
          </div>
        </template>

        <template v-else-if="form.type === 'toll'">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <FormField label="Départ" optional label-class="block text-sm font-medium text-gray-700 mb-1.5" v-slot="{ id }"><input :id="id" v-model="form.departure" type="text" class="w-full rounded-lg border-gray-300 shadow-sm text-sm" /></FormField>
            <FormField label="Arrivée" optional label-class="block text-sm font-medium text-gray-700 mb-1.5" v-slot="{ id }"><input :id="id" v-model="form.arrival" type="text" class="w-full rounded-lg border-gray-300 shadow-sm text-sm" /></FormField>
          </div>
          <FormField label="Montant (€)" label-class="block text-sm font-medium text-gray-700 mb-1.5" v-slot="{ id }"><input :id="id" v-model.number="form.amount" type="number" min="0" step="0.01" class="w-full rounded-lg border-gray-300 shadow-sm text-sm" placeholder="0,00" /></FormField>
        </template>

        <template v-else-if="form.type === 'parking'">
          <div class="bg-rose-50 border border-rose-100 rounded-xl p-4 text-sm text-rose-700">
            <p class="font-medium">Frais de parking</p>
            <p class="mt-1 text-rose-600">Déductibles en complément du barème kilométrique · Justificatif requis</p>
          </div>
          <FormField label="Lieu" optional label-class="block text-sm font-medium text-gray-700 mb-1.5" v-slot="{ id }"><input :id="id" v-model="form.departure" type="text" class="w-full rounded-lg border-gray-300 shadow-sm text-sm" placeholder="ex : Parking Gare de Lyon" /></FormField>
          <FormField label="Montant (€)" label-class="block text-sm font-medium text-gray-700 mb-1.5" v-slot="{ id }"><input :id="id" v-model.number="form.amount" type="number" min="0" step="0.01" class="w-full rounded-lg border-gray-300 shadow-sm text-sm" placeholder="0,00" /></FormField>
          <div>
            <p class="block text-sm font-medium text-gray-700 mb-1.5">Justificatif PDF <span class="font-normal text-gray-500">(facultatif)</span></p>
            <label class="flex items-center gap-2 cursor-pointer">
              <span class="has-focus-ring px-3 py-1.5 rounded-lg border border-dashed border-gray-300 bg-gray-50 text-sm text-gray-600 hover:bg-gray-100 flex items-center gap-2">
                <span aria-hidden="true">📎</span>
                {{ parkingReceiptFile ? parkingReceiptFile.name : (expense && (expense as ParkingExpense).receiptFilename ? (expense as ParkingExpense).receiptFilename! : 'Choisir un fichier…') }}
              </span>
              <input type="file" accept=".pdf,application/pdf" class="sr-only" aria-label="Justificatif PDF (facultatif)" @change="onReceiptSelected" />
            </label>
            <button v-if="parkingReceiptFile" type="button" aria-label="Retirer le justificatif choisi" @click="parkingReceiptFile = null" class="mt-1 text-xs text-red-600 hover:text-red-700">Retirer</button>
          </div>
        </template>

        <template v-else-if="form.type === 'meal'">
          <!-- Toggle sans justificatif -->
          <label class="flex items-center gap-3 cursor-pointer select-none">
            <span class="has-focus-ring rounded-full relative inline-flex h-5 w-9 shrink-0">
              <input type="checkbox" role="switch" v-model="form.withoutReceipt" class="peer sr-only" />
              <span class="w-9 h-5 rounded-full bg-gray-200 peer-checked:bg-orange-500 transition-colors"></span>
              <span class="absolute top-0.5 left-0.5 h-4 w-4 rounded-full switch-knob shadow transition-transform peer-checked:translate-x-4"></span>
            </span>
            <span class="text-sm font-medium text-gray-700">Sans justificatif</span>
          </label>

          <div v-if="form.withoutReceipt" class="bg-orange-50 border border-orange-100 rounded-xl p-4 text-sm text-orange-700">
            <p class="font-medium">Mode forfaitaire</p>
            <p class="mt-1 text-orange-600">Déduction directe de <strong>{{ fmtEur(mealRate) }}</strong> par repas (valeur repas domicile {{ mealRateYear }}).</p>
          </div>

          <template v-else>
            <div class="bg-orange-50 border border-orange-100 rounded-xl p-4 text-sm text-orange-700">
              <p class="font-medium">Repas professionnel</p>
              <p class="mt-1 text-orange-600"><strong>{{ fmtEur(mealRate) }}</strong> (valeur repas à domicile {{ mealRateYear }}) seront déduits automatiquement du montant saisi.</p>
            </div>
            <FormField label="Montant du repas (€)" label-class="block text-sm font-medium text-gray-700 mb-1.5" v-slot="{ id }"><input :id="id" v-model.number="form.mealAmount" type="number" min="0" step="0.01" class="w-full rounded-lg border-gray-300 shadow-sm text-sm" placeholder="ex : 12,50" /></FormField>

            <!-- Ticket-restaurant -->
            <label class="flex items-center gap-2 cursor-pointer select-none text-sm text-gray-600">
              <input type="checkbox" v-model="form.useTicketRestaurant" class="rounded border-gray-300 text-orange-500" />
              Ticket-restaurant (part employeur)
            </label>
            <FormField v-if="form.useTicketRestaurant" label="Part employeur (€)" label-class="block text-sm font-medium text-gray-700 mb-1.5" v-slot="{ id }">
              <input :id="id" v-model.number="form.employerTicketContribution" type="number" min="0" step="0.01" class="w-full rounded-lg border-gray-300 shadow-sm text-sm" placeholder="ex : 5,00" />
            </FormField>

            <p v-if="mealDeductible > 0" class="text-xs text-emerald-700">Montant déductible : {{ fmtEur(mealDeductible) }}</p>
            <p v-else-if="form.mealAmount > 0" class="text-xs text-amber-700">Montant non déductible (inférieur ou égal au seuil).</p>
          </template>
        </template>

        <template v-else>
          <div class="bg-emerald-50 border border-emerald-100 rounded-xl p-4 text-sm text-emerald-700">
            <p class="font-medium">Indemnité télétravail</p>
            <p class="mt-1 text-emerald-600">Montant journalier selon le barème fiscal de l'année · Plafond 232 jours/an</p>
          </div>
        </template>

        <FormField label="Description" optional label-class="block text-sm font-medium text-gray-700 mb-1.5" v-slot="{ id }">
          <input :id="id" v-model="form.description" type="text" class="w-full rounded-lg border-gray-300 shadow-sm text-sm" placeholder="Motif, client…" />
        </FormField>
        <FormError :message="error" />
        </div></div>
    </div>

    <template v-if="!expense || editing" #footer>
      <div class="flex gap-3">
        <button type="button" @click="editing ? cancelEdit() : $emit('close')" class="flex-1 px-4 py-2 border border-gray-200 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Annuler</button>
        <button type="button" @click="save" :disabled="saving" class="flex-1 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 rounded-lg text-sm font-medium text-white">
          {{ saving ? 'Enregistrement…' : 'Enregistrer' }}
        </button>
      </div>
    </template>
  </BaseModal>
</template>

<script setup lang="ts">
import { fmtEur } from '@/utils/formatting'
import { ref, computed, watch, nextTick, useId } from 'vue'
import { useExpenseStore } from '@/stores/expenseStore'
import { usePersonStore } from '@/stores/personStore'
import { useAuthStore } from '@/stores/authStore'
import { expenseApi } from '@/api/expenseApi'
import { EXPENSE_TYPES, VEHICLE_TYPES, expenseBadgeClass, expenseIcon, expenseIconName, vehicleLabel } from '@/utils/expense'
import { acceptsReceipt } from '@/utils/receipt'
import AppIcon from '@/components/ui/AppIcon.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import ConfirmModal from '@/components/ui/ConfirmModal.vue'
import { useToast } from '@/composables/useToast'
import type { Expense, TravelExpense, TollExpense, MealExpense, ParkingExpense, VehicleType } from '@/types'
import InfoRow from '@/components/ui/InfoRow.vue'
import ToggleField from '@/components/ui/ToggleField.vue'
import { useRouteDistance } from '@/composables/useRouteDistance'
import { useFavoriteRoutes } from '@/composables/useFavoriteRoutes'
import AddressAutocompleteInput from '@/components/ui/AddressAutocompleteInput.vue'
import FormField from '@/components/ui/FormField.vue'
import FormError from '@/components/ui/FormError.vue'
import { useConfirm } from '@/composables/useConfirm'
import type { AddressSuggestion } from '@/composables/useAddressAutocomplete'

const props = defineProps<{ date: string; expense?: Expense | null; prefill?: Expense | null }>()
const emit = defineEmits<{ close: []; saved: []; duplicate: [expense: Expense] }>()

const expenseStore = useExpenseStore()
const personStore = usePersonStore()
const authStore = useAuthStore()
const typeDescriptions: Record<string, string> = { travel: 'Vos déplacements professionnels', remote_work: 'Une journée à domicile', toll: 'Autoroutes et péages', meal: 'Vos repas professionnels', parking: 'Stationnement et parking' }
const uid = useId()
const { confirm } = useConfirm()
const editing = ref(false)
const saving = ref(false)
const error = ref('')

const { calculating, calcError, calculate } = useRouteDistance()
const { favorites, saveFavorite, removeFavorite } = useFavoriteRoutes(
  computed(() => personStore.activePerson?.id)
)

const personInitials = computed(() => {
  const p = personStore.activePerson
  return p ? (p.firstName[0] + p.lastName[0]).toUpperCase() : '?'
})

async function togglePersonFavorite() {
  if (!personStore.activePerson) return
  await personStore.toggleFavorite(personStore.activePerson.id)
}
const showSaveFavorite = ref(false)
const favoriteName = ref('')
const favoriteNameInput = ref<HTMLInputElement | null>(null)

const departureCoords = ref<{ lat: number; lng: number } | null>(null)
const arrivalCoords = ref<{ lat: number; lng: number } | null>(null)

function onDepartureSelect(s: AddressSuggestion) {
  departureCoords.value = { lat: s.lat, lng: s.lng }
  autoCalcIfReady()
}

function onArrivalSelect(s: AddressSuggestion) {
  arrivalCoords.value = { lat: s.lat, lng: s.lng }
  autoCalcIfReady()
}

async function autoCalcIfReady() {
  if (!departureCoords.value || !arrivalCoords.value) return
  calculating.value = true
  calcError.value = ''
  try {
    const km = await expenseApi.getDistance(
      departureCoords.value.lat, departureCoords.value.lng,
      arrivalCoords.value.lat, arrivalCoords.value.lng,
    )
    form.value.distanceKm = km
  } catch {
    calcError.value = 'Calcul indisponible, saisie manuelle.'
  } finally {
    calculating.value = false
  }
}

async function applyFavorite(fav: typeof favorites.value[number]) {
  form.value.departure = fav.departure
  form.value.arrival = fav.arrival
  form.value.vehicleType = fav.vehicleType
  form.value.vehiclePower = fav.vehiclePower ?? 5
  form.value.isElectric = fav.isElectric
  form.value.roundTrip = fav.roundTrip
  departureCoords.value = null
  arrivalCoords.value = null
  const km = await calculate(fav.departure, fav.arrival)
  if (km !== null) form.value.distanceKm = km
}

async function calcDistance() {
  const km = await calculate(form.value.departure, form.value.arrival)
  if (km !== null) form.value.distanceKm = km
}

async function openSaveFavorite() {
  favoriteName.value = [form.value.departure, form.value.arrival].filter(Boolean).join(' → ')
  showSaveFavorite.value = true
  await nextTick()
  favoriteNameInput.value?.focus()
}

async function confirmSaveFavorite() {
  if (!favoriteName.value.trim()) return
  await saveFavorite({
    name: favoriteName.value.trim(),
    departure: form.value.departure,
    arrival: form.value.arrival,
    vehicleType: form.value.vehicleType,
    vehiclePower: form.value.vehiclePower,
    isElectric: form.value.isElectric,
    roundTrip: form.value.roundTrip,
  })
  showSaveFavorite.value = false
  favoriteName.value = ''
}

const formattedDate = computed(() =>
  new Date(props.date + 'T12:00:00').toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
)

function buildForm(source?: Expense | null) {
  if (source?.type === 'travel') {
    const t = source as TravelExpense
    return { type: 'travel' as const, vehicleType: t.vehicleType, departure: t.departure ?? '', arrival: t.arrival ?? '', distanceKm: t.distanceKm, vehiclePower: t.vehiclePower ?? (authStore.user?.defaultFiscalPower ?? 5), amount: 0, mealAmount: 0, description: t.description ?? '', roundTrip: t.roundTrip, isElectric: t.isElectric }
  }
  if (source?.type === 'toll') {
    const t = source as TollExpense
    return { type: 'toll' as const, vehicleType: 'car' as VehicleType, departure: t.departure ?? '', arrival: t.arrival ?? '', distanceKm: 0, vehiclePower: authStore.user?.defaultFiscalPower ?? 5, amount: t.tollAmount, mealAmount: 0, description: t.description ?? '', roundTrip: false, isElectric: false }
  }
  if (source?.type === 'parking') {
    const p = source as ParkingExpense
    return { type: 'parking' as const, vehicleType: 'car' as VehicleType, departure: p.location ?? '', arrival: '', distanceKm: 0, vehiclePower: authStore.user?.defaultFiscalPower ?? 5, amount: p.parkingAmount, mealAmount: 0, description: p.description ?? '', roundTrip: false, isElectric: false }
  }
  if (source?.type === 'meal') {
    const m = source as MealExpense
    return { type: 'meal' as const, vehicleType: 'car' as VehicleType, departure: '', arrival: '', distanceKm: 0, vehiclePower: authStore.user?.defaultFiscalPower ?? 5, amount: 0, mealAmount: m.mealAmount, description: m.description ?? '', roundTrip: false, isElectric: false, employerTicketContribution: m.employerTicketContribution, withoutReceipt: m.withoutReceipt, useTicketRestaurant: m.employerTicketContribution > 0 }
  }
  return {
    type: (source?.type ?? 'travel') as 'travel' | 'remote_work' | 'toll' | 'meal' | 'parking',
    vehicleType: 'car' as VehicleType,
    departure: '',
    arrival: '',
    distanceKm: 0,
    vehiclePower: authStore.user?.defaultFiscalPower ?? 5,
    amount: 0,
    mealAmount: 0,
    description: source?.description ?? '',
    roundTrip: false,
    isElectric: false,
    employerTicketContribution: 0,
    withoutReceipt: false,
    useTicketRestaurant: false,
  }
}

const form = ref(buildForm(props.prefill ?? props.expense))
const parkingReceiptFile = ref<File | null>(null)

function onReceiptSelected(e: Event) {
  const input = e.target as HTMLInputElement
  parkingReceiptFile.value = input.files?.[0] ?? null
}

async function viewReceipt(id: string) {
  try {
    const blob = await expenseApi.downloadReceipt(id)
    const url = URL.createObjectURL(blob)
    window.open(url, '_blank')
    setTimeout(() => URL.revokeObjectURL(url), 15000)
  } catch { error.value = 'Impossible de charger le justificatif.' }
}

async function attachReceiptToExisting(id: string, e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (!file) return
  try {
    await expenseApi.uploadReceipt(id, file)
    emit('saved')
  } catch { error.value = 'Erreur lors de l\'envoi du justificatif.' }
}

async function removeReceipt(id: string) {
  if (!await confirm({ title: 'Supprimer le justificatif ?', message: 'Le fichier sera retiré de ce frais.', confirmLabel: 'Supprimer' })) return
  try {
    await expenseApi.deleteReceipt(id)
    emit('saved')
  } catch { error.value = 'Erreur lors de la suppression.' }
}

const mealRate = ref(5.35)
const mealRateYear = ref('')

async function fetchMealRate() {
  const year = parseInt(props.date.slice(0, 4))
  try {
    const config = await expenseApi.getFiscalConfig(year)
    mealRate.value = config.homeMealValue
    mealRateYear.value = String(year)
  } catch {
    mealRate.value = 5.35
  }
}

const mealDeductible = computed(() => {
  const raw = form.value.mealAmount - mealRate.value - (form.value.useTicketRestaurant ? form.value.employerTicketContribution : 0)
  return Math.max(0, raw)
})

watch(() => form.value.type, (type) => { if (type === 'meal') fetchMealRate() }, { immediate: true })

function startEdit() {
  form.value = buildForm(props.expense)
  editing.value = true
}

function cancelEdit() {
  editing.value = false
}

const expenseTypes = EXPENSE_TYPES
const vehicleTypes = VEHICLE_TYPES
const vehicleTypeLabel = vehicleLabel
const badgeClass = expenseBadgeClass

async function save() {
  error.value = ''
  if (!personStore.activePerson) { error.value = 'Sélectionnez une personne dans le menu.'; return }
  if (form.value.type === 'travel' && form.value.distanceKm <= 0) { error.value = 'Distance requise (> 0).'; return }
  if (form.value.type === 'toll' && form.value.amount <= 0) { error.value = 'Montant requis (> 0).'; return }
  if (form.value.type === 'meal' && !form.value.withoutReceipt && form.value.mealAmount <= 0) { error.value = 'Montant requis (> 0).'; return }
  if (form.value.type === 'parking' && form.value.amount <= 0) { error.value = 'Montant requis (> 0).'; return }

  saving.value = true
  try {
    if (props.expense && editing.value) {
      // Mode édition
      const f = form.value
      if (f.type === 'travel') {
        await expenseStore.update(props.expense.id, { departure: f.departure || null, arrival: f.arrival || null, distanceKm: f.distanceKm, vehiclePower: f.vehicleType !== 'moped' ? f.vehiclePower : null, roundTrip: f.roundTrip, vehicleType: f.vehicleType, isElectric: f.vehicleType === 'car' ? f.isElectric : false, description: f.description || null })
      } else if (f.type === 'toll') {
        await expenseStore.update(props.expense.id, { amount: f.amount, departure: f.departure || null, arrival: f.arrival || null, description: f.description || null })
      } else if (f.type === 'parking') {
        await expenseStore.update(props.expense.id, { amount: f.amount, location: f.departure || null, description: f.description || null })
        if (parkingReceiptFile.value) {
          await expenseApi.uploadReceipt(props.expense.id, parkingReceiptFile.value)
        }
      } else if (f.type === 'meal') {
        await expenseStore.update(props.expense.id, { mealAmount: f.withoutReceipt ? 0 : f.mealAmount, employerTicketContribution: f.useTicketRestaurant ? f.employerTicketContribution : 0, withoutReceipt: f.withoutReceipt, description: f.description || null })
      } else {
        await expenseStore.update(props.expense.id, { description: f.description || null })
      }
    } else {
      // Mode création
      const base = { personId: personStore.activePerson.id, date: props.date }
      if (form.value.type === 'travel') {
        await expenseStore.create({ ...base, type: 'travel', distanceKm: form.value.distanceKm, vehicleType: form.value.vehicleType, vehiclePower: form.value.vehicleType !== 'moped' ? form.value.vehiclePower : undefined, isElectric: form.value.vehicleType === 'car' ? form.value.isElectric : undefined, departure: form.value.departure || undefined, arrival: form.value.arrival || undefined, description: form.value.description || undefined, roundTrip: form.value.roundTrip })
      } else if (form.value.type === 'remote_work') {
        await expenseStore.create({ ...base, type: 'remote_work', description: form.value.description || undefined })
      } else if (form.value.type === 'toll') {
        await expenseStore.create({ ...base, type: 'toll', amount: form.value.amount, departure: form.value.departure || undefined, arrival: form.value.arrival || undefined, description: form.value.description || undefined })
      } else if (form.value.type === 'parking') {
        const newId = await expenseStore.create({ ...base, type: 'parking', amount: form.value.amount, location: form.value.departure || undefined, description: form.value.description || undefined })
        if (parkingReceiptFile.value) {
          await expenseApi.uploadReceipt(newId, parkingReceiptFile.value)
        }
      } else {
        await expenseStore.create({ ...base, type: 'meal', mealAmount: form.value.withoutReceipt ? 0 : form.value.mealAmount, employerTicketContribution: form.value.useTicketRestaurant ? form.value.employerTicketContribution : 0, withoutReceipt: form.value.withoutReceipt, description: form.value.description || undefined })
      }
    }
    emit('saved')
  } catch { error.value = 'Une erreur est survenue.' }
  finally { saving.value = false }
}

const { show: showToast } = useToast()
const showSeriesConfirm = ref(false)
const deletingSeries = ref(false)

async function deleteSeries() {
  const current = props.expense
  showSeriesConfirm.value = false
  if (!current?.seriesId || deletingSeries.value) return
  deletingSeries.value = true
  try {
    const { deleted, kept } = await expenseApi.deleteSeries(current.seriesId, current.personId)
    if (kept > 0) {
      const deletedText = `${deleted} ${deleted > 1 ? 'frais supprimés' : 'frais supprimé'}`
      const keptText = kept > 1 ? `${kept} conservés car ils ont un justificatif` : `${kept} conservé car il a un justificatif`
      showToast(`${deletedText} · ${keptText}`, 'info', 6000)
    }
    emit('saved')
  } catch {
    showToast('Erreur lors de la suppression de la série.', 'error')
  } finally {
    deletingSeries.value = false
  }
}

async function confirmDelete() {
  if (!props.expense) return
  if (!await confirm({ title: 'Supprimer ce frais ?', message: `${props.expense.typeLabel} du ${formattedDate.value} sera supprimé.`, confirmLabel: 'Supprimer' })) return
  error.value = ''
  try {
    await expenseStore.remove(props.expense.id)
  } catch {
    error.value = 'Ce frais n’a pas pu être supprimé. Réessayez dans un instant.'
    return
  }
  emit('saved')
}
</script>
