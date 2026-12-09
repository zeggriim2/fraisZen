<template>
  <div class="workspace-page admin-workspace">
    <AdminSectionNav />
    <div class="workspace-title account-heading">
      <div>
        <RouterLink to="/admin/users" class="admin-back-link"><span aria-hidden="true">←</span> Retour aux utilisateurs</RouterLink>
        <h1 class="break-all">{{ user?.email ?? 'Compte utilisateur' }}</h1>
      </div>
    </div>

    <p v-if="loading" role="status" class="text-gray-600 text-sm">Chargement du compte…</p>

    <div v-else-if="loadError" role="alert" class="bg-white rounded-2xl border border-gray-200 p-6 text-sm text-red-700">
      {{ loadError }} <button type="button" class="quiet-button ml-2" @click="load">Réessayer</button>
    </div>

    <div v-else-if="user" class="account-detail-grid">
      <section class="bg-white rounded-2xl border border-gray-200 p-6" aria-labelledby="compte-titre">
        <h2 id="compte-titre" class="text-sm font-semibold text-gray-700 mb-4">Informations du compte</h2>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm break-words">
          <div><dt class="text-xs text-gray-600 mb-1">Email</dt><dd class="text-gray-800">{{ user.email }}</dd></div>
          <div><dt class="text-xs text-gray-600 mb-1">Inscription</dt><dd class="text-gray-800">{{ formatDate(user.createdAt) }}</dd></div>
          <div><dt class="text-xs text-gray-600 mb-1">Rôle</dt><dd class="text-gray-800">{{ user.roles.includes('ROLE_ADMIN') ? 'Administrateur' : 'Utilisateur' }}</dd></div>
          <div><dt class="text-xs text-gray-600 mb-1">Année fiscale par défaut</dt><dd class="text-gray-800">{{ user.defaultYear ?? 'Non renseignée' }}</dd></div>
        </dl>
      </section>

      <section class="bg-white rounded-2xl border border-gray-200 p-6" aria-labelledby="abonnement-titre">
        <h2 id="abonnement-titre" class="text-sm font-semibold text-gray-700 mb-4">Abonnement</h2>
        <form class="flex flex-wrap items-end gap-4" @submit.prevent="saveStatus">
          <div>
            <p class="text-xs text-gray-600 mb-1">Statut actuel</p>
            <span :class="['px-2 py-0.5 rounded-full text-xs font-medium', statusTone(user.subscriptionStatus)]">
              {{ statusLabel(user.subscriptionStatus) }}
            </span>
          </div>
          <FormField label="Nouveau statut" label-class="block text-xs text-gray-600 mb-1" class="flex-1 min-w-[10rem]" v-slot="{ id }">
            <select :id="id" v-model="newStatus" class="admin-input w-full" @change="statusMessage = ''">
              <!-- Sans abonnement (ou en retard, géré par Stripe) : rien n'est présélectionné, l'enregistrement
                   ne transforme plus « Aucun abonnement » en « Inactif » par mégarde. -->
              <option v-if="!isEditableStatus(user.subscriptionStatus)" value="" disabled>Choisir un statut</option>
              <option v-for="s in EDITABLE_STATUSES" :key="s" :value="s">{{ statusLabel(s) }}</option>
            </select>
          </FormField>
          <button type="submit" :disabled="savingStatus || !newStatus || newStatus === user.subscriptionStatus" class="primary-action">
            {{ savingStatus ? 'Enregistrement…' : 'Enregistrer' }}
          </button>
        </form>
        <p role="status" class="text-xs text-emerald-800 mt-2 min-h-[1rem]">{{ statusMessage }}</p>
        <p role="alert" class="text-xs text-red-700 empty:hidden">{{ statusError }}</p>
      </section>

      <section class="account-people bg-white rounded-2xl border border-gray-200 p-6 overflow-x-auto" aria-labelledby="personnes-titre">
        <h2 id="personnes-titre" class="text-sm font-semibold text-gray-700 mb-4">Personnes ({{ user.persons.length }})</h2>
        <p v-if="user.persons.length === 0" class="text-gray-600 text-sm">Aucune personne.</p>
        <table v-else class="admin-table w-full text-sm">
          <caption class="sr-only">Personnes rattachées au compte</caption>
          <thead>
            <tr class="border-b border-gray-200">
              <th scope="col" class="text-left text-xs font-semibold text-gray-600">Nom</th>
              <th scope="col" class="text-left text-xs font-semibold text-gray-600">Email</th>
              <th scope="col" class="text-right text-xs font-semibold text-gray-600">Dépenses</th>
              <th scope="col" class="text-left text-xs font-semibold text-gray-600">Créée le</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in user.persons" :key="p.id" class="border-b border-gray-100">
              <th scope="row" class="text-left font-normal text-gray-800">{{ p.fullName }}</th>
              <td class="text-gray-600">{{ p.email ?? 'Non renseigné' }}</td>
              <td class="text-gray-600 text-right tabular-nums">{{ fmtNumber(p.expenseCount) }}</td>
              <td class="text-gray-600 whitespace-nowrap">{{ formatDate(p.createdAt) }}</td>
            </tr>
          </tbody>
        </table>
      </section>

      <section class="account-actions bg-white rounded-2xl border border-gray-200 p-6" aria-labelledby="actions-titre">
        <h2 id="actions-titre" class="text-sm font-semibold text-gray-700 mb-4">Actions</h2>
        <div class="flex flex-wrap gap-3">
          <button type="button" @click="impersonate" :disabled="impersonating" class="quiet-button">
            {{ impersonating ? 'Génération du lien…' : 'Se connecter en tant que cet utilisateur' }}
          </button>
          <button type="button" @click="confirmDelete" :disabled="deleting" class="quiet-button admin-danger-button">
            {{ deleting ? 'Suppression…' : 'Supprimer le compte' }}
          </button>
        </div>
        <p role="alert" class="text-xs text-red-700 mt-2 empty:hidden">{{ actionError }}</p>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import AdminSectionNav from '@/components/ui/AdminSectionNav.vue'
import FormField from '@/components/ui/FormField.vue'
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { adminApi, type AdminUserDetail } from '@/api/adminApi'
import { useConfirm } from '@/composables/useConfirm'
import { useToast } from '@/composables/useToast'
import { extractApiError } from '@/utils/apiError'
import { fmtNumber } from '@/utils/formatting'
import { EDITABLE_STATUSES, isEditableStatus, statusLabel, statusTone } from '@/utils/subscriptionStatus'

const route = useRoute()
const router = useRouter()
const { confirm } = useConfirm()
const toast = useToast()
const id = route.params.id as string

const user = ref<AdminUserDetail | null>(null)
const loading = ref(true)
const loadError = ref('')
const newStatus = ref('')
const savingStatus = ref(false)
const statusMessage = ref('')
const statusError = ref('')
const impersonating = ref(false)
const deleting = ref(false)
const actionError = ref('')

async function load() {
  loading.value = true
  loadError.value = ''
  try {
    user.value = await adminApi.getUser(id)
    newStatus.value = isEditableStatus(user.value.subscriptionStatus) ? user.value.subscriptionStatus : ''
  } catch (e) {
    loadError.value = extractApiError(e, 'Impossible de charger ce compte.')
  } finally {
    loading.value = false
  }
}

async function saveStatus() {
  if (!newStatus.value) return
  savingStatus.value = true
  statusMessage.value = ''
  statusError.value = ''
  try {
    await adminApi.updateSubscription(id, newStatus.value)
    if (user.value) user.value.subscriptionStatus = newStatus.value
    // Message conservé jusqu'au prochain changement (avant : effacé au bout de 2 s).
    statusMessage.value = `Statut enregistré : ${statusLabel(newStatus.value)}.`
  } catch (e) {
    statusError.value = extractApiError(e, 'Le statut n’a pas pu être enregistré.')
  } finally {
    savingStatus.value = false
  }
}

async function impersonate() {
  impersonating.value = true
  actionError.value = ''
  try {
    const { token } = await adminApi.impersonate(id)
    const url = new URL(window.location.origin)
    url.pathname = '/calendar'
    url.searchParams.set('impersonate_token', token)
    window.open(url.toString(), '_blank')
  } catch {
    actionError.value = 'Impossible de générer le lien de connexion.'
  } finally {
    impersonating.value = false
  }
}

async function confirmDelete() {
  const confirmed = await confirm({
    title: 'Supprimer ce compte ?',
    message: `Le compte ${user.value?.email ?? ''} sera supprimé définitivement. Cette action est irréversible.`,
    confirmLabel: 'Supprimer le compte',
  })
  if (!confirmed) return
  deleting.value = true
  actionError.value = ''
  try {
    await adminApi.deleteUser(id)
    toast.show('Compte supprimé.')
    router.push('/admin/users')
  } catch (e) {
    actionError.value = extractApiError(e, 'La suppression a échoué.')
  } finally {
    deleting.value = false
  }
}

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('fr-FR')
}

onMounted(load)
</script>
