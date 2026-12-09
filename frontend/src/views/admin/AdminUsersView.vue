<template>
  <div class="workspace-page admin-workspace">
    <AdminSectionNav />
    <div class="workspace-title">
      <div><span class="eyebrow">GESTION DES COMPTES</span><h1>Votre communauté, en un regard.</h1><p>Retrouvez les profils, les abonnements et les accès.</p></div>
      <button type="button" @click="exportCsv" :disabled="exporting" class="primary-action">
        {{ exporting ? 'Export en cours…' : 'Exporter CSV' }}
      </button>
    </div>

    <!-- Filtres : libellés visibles reliés aux champs (WCAG 1.3.1, 3.3.2). -->
    <div class="directory-toolbar admin-filters" role="search">
      <FormField label="Rechercher" :label-class="filterLabelClass" class="flex-1" v-slot="{ id }">
        <input
          :id="id" v-model="search" @input="debouncedLoad"
          type="search" placeholder="Ex. : alice@example.com" autocomplete="off"
          class="admin-input w-full"
        />
      </FormField>
      <FormField label="Statut d’abonnement" :label-class="filterLabelClass" v-slot="{ id }">
        <select :id="id" v-model="statusFilter" @change="page = 1; load()" class="admin-input">
          <option value="">Tous les statuts</option>
          <option value="active">Actif</option>
          <option value="past_due">En retard</option>
          <option value="canceled">Annulé</option>
          <option value="inactive">Inactif</option>
          <option :value="NO_SUBSCRIPTION_FILTER">Aucun abonnement</option>
        </select>
      </FormField>
    </div>

    <!-- Nombre de résultats annoncé à chaque recherche ou filtre. -->
    <div class="directory-result-count" role="status">
      <span v-if="loading">Recherche en cours…</span>
      <span v-else-if="!error">{{ fmtNumber(total) }} compte{{ total > 1 ? 's' : '' }} correspondant{{ total > 1 ? 's' : '' }}</span>
      <span v-if="pages > 1">Page {{ page }} sur {{ pages }}</span>
    </div>
    <p v-if="error" role="alert" class="text-sm text-red-700 mb-4">{{ error }} <button type="button" class="quiet-button ml-2" @click="load">Réessayer</button></p>

    <div class="bg-white rounded-2xl border border-gray-200 overflow-x-auto" :aria-busy="loading">
      <p v-if="loading && !users.length" class="p-8 text-center text-gray-600 text-sm">Chargement des comptes…</p>
      <table v-else-if="!error" class="admin-table w-full text-sm">
        <caption class="sr-only">Comptes utilisateurs, page {{ page }} sur {{ Math.max(1, pages) }}</caption>
        <thead>
          <tr class="border-b border-gray-200">
            <th scope="col" class="text-left text-xs font-semibold text-gray-600">Email</th>
            <th scope="col" class="text-left text-xs font-semibold text-gray-600">Abonnement</th>
            <th scope="col" class="text-left text-xs font-semibold text-gray-600">Inscription</th>
            <th scope="col" class="text-right text-xs font-semibold text-gray-600">Personnes</th>
            <th scope="col"><span class="sr-only">Fiche</span></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="user in users" :key="user.id" class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
            <td class="text-gray-800"><div class="account-cell"><span class="avatar" aria-hidden="true">{{ user.email.charAt(0).toUpperCase() }}</span><div><strong>{{ user.email }}</strong><small>{{ user.roles.includes('ROLE_ADMIN') ? 'Administrateur' : 'Utilisateur' }}</small></div></div></td>
            <td>
              <span :class="['px-2 py-0.5 rounded-full text-xs font-medium whitespace-nowrap', statusTone(user.subscriptionStatus)]">
                {{ statusLabel(user.subscriptionStatus) }}
              </span>
            </td>
            <td class="text-gray-600 whitespace-nowrap">{{ formatDate(user.createdAt) }}</td>
            <td class="text-gray-600 text-right tabular-nums">{{ fmtNumber(user.personCount) }}</td>
            <td class="text-right">
              <RouterLink :to="`/admin/users/${user.id}`" class="admin-text-link whitespace-nowrap">
                Voir<span class="sr-only"> le compte de {{ user.email }}</span> <span aria-hidden="true">→</span>
              </RouterLink>
            </td>
          </tr>
          <tr v-if="users.length === 0">
            <td colspan="5" class="py-8 text-center text-gray-600 text-sm">Aucun compte ne correspond à cette recherche.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination : précédent / suivant et page courante annoncée (aria-current). -->
    <nav v-if="pages > 1" class="admin-pagination" aria-label="Pagination des comptes">
      <button type="button" class="quiet-button" :disabled="page === 1" @click="goTo(page - 1)">
        <span aria-hidden="true">←</span> Précédente
      </button>
      <ul>
        <li v-for="p in pageList" :key="p">
          <span v-if="p === 0" aria-hidden="true" class="px-1 text-gray-500">…</span>
          <button
            v-else type="button" @click="goTo(p)"
            :aria-current="p === page ? 'page' : undefined"
            :aria-label="`Page ${p}`"
            :class="{ active: p === page }"
          >{{ p }}</button>
        </li>
      </ul>
      <button type="button" class="quiet-button" :disabled="page === pages" @click="goTo(page + 1)">
        Suivante <span aria-hidden="true">→</span>
      </button>
    </nav>
  </div>
</template>

<script setup lang="ts">
import AdminSectionNav from '@/components/ui/AdminSectionNav.vue'
import FormField from '@/components/ui/FormField.vue'
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { adminApi, type AdminUser } from '@/api/adminApi'
import { useToast } from '@/composables/useToast'
import { fmtNumber } from '@/utils/formatting'
import { NO_SUBSCRIPTION_FILTER, statusLabel, statusTone } from '@/utils/subscriptionStatus'

const toast = useToast()
const filterLabelClass = 'block text-xs font-medium text-gray-600 mb-1'

const users = ref<AdminUser[]>([])
const loading = ref(true)
const error = ref('')
const exporting = ref(false)
let loadVersion = 0
const search = ref('')
const statusFilter = ref('')
const page = ref(1)
const total = ref(0)
const pages = ref(1)

// Pages affichées : la première, la dernière et deux voisines de la page courante ; 0 = ellipse.
const pageList = computed(() => {
  const list: number[] = []
  for (let p = 1; p <= pages.value; p++) {
    if (p === 1 || p === pages.value || Math.abs(p - page.value) <= 2) list.push(p)
    else if (list[list.length - 1] !== 0) list.push(0)
  }
  return list
})

let debounceTimer: ReturnType<typeof setTimeout>

function debouncedLoad() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => { page.value = 1; load() }, 300)
}

// Les boutons de pagination ne sont pas désactivés pendant le chargement : un bouton
// désactivé perd le focus clavier. Un clic pendant un chargement est ignoré.
function goTo(p: number) {
  if (loading.value || p < 1 || p > pages.value || p === page.value) return
  page.value = p
  load()
}

async function load() {
  const version = ++loadVersion
  loading.value = true
  error.value = ''
  try {
    const res = await adminApi.getUsers({
      search: search.value || undefined,
      status: statusFilter.value || undefined,
      page: page.value,
    })
    if (version !== loadVersion) return
    users.value = res.items
    total.value = res.total
    pages.value = res.pages
  } catch {
    if (version !== loadVersion) return
    // Ne pas laisser l'ancienne liste (ou « aucun compte ») sous une recherche ou une page qui a échoué.
    users.value = []
    total.value = 0
    pages.value = 0
    error.value = 'Impossible de charger les utilisateurs.'
  } finally {
    if (version === loadVersion) loading.value = false
  }
}

async function exportCsv() {
  exporting.value = true
  try {
    const blob = await adminApi.exportCsv()
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `users-${new Date().toISOString().slice(0, 10)}.csv`
    a.click()
    URL.revokeObjectURL(url)
  } catch {
    toast.show('L’export CSV a échoué. Réessayez.', 'error')
  } finally {
    exporting.value = false
  }
}

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('fr-FR')
}

onUnmounted(() => { clearTimeout(debounceTimer); loadVersion++ })
onMounted(load)
</script>
