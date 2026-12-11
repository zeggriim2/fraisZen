<template>
  <div class="workspace-page settings-workspace max-w-3xl mx-auto space-y-6">
    <div class="workspace-title"><div><span class="eyebrow">VOTRE ESPACE</span><h1>Paramètres</h1><p>Compte, sécurité, abonnement et préférences.</p></div></div>

    <!-- Compte -->
    <section class="bg-white rounded-2xl border border-gray-200 divide-y divide-gray-100">
      <div class="px-6 py-4">
        <h2 class="text-sm font-semibold text-gray-700">Mon compte</h2>
      </div>

      <form @submit.prevent="saveProfile('account')" class="px-6 py-5 space-y-4">
        <FormField label="Adresse e-mail" label-class="block text-xs font-medium text-gray-600 mb-1" v-slot="{ id }">
          <input :id="id" autocomplete="email" v-model="form.email" type="email" required
            class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
        </FormField>
        <div class="flex items-center gap-3">
          <button type="submit" :disabled="profileSaving"
            class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 disabled:opacity-50 transition-colors">
            {{ profileSaving ? 'Enregistrement…' : 'Enregistrer' }}
          </button>
          <span role="status" class="text-sm text-emerald-700">{{ profileSuccess && profileSection === 'account' ? 'Modifications enregistrées.' : '' }}</span>
          <span role="alert" class="text-sm text-red-600">{{ profileSection === 'account' ? profileError : '' }}</span>
        </div>
      </form>
    </section>

    <!-- Mot de passe -->
    <section class="bg-white rounded-2xl border border-gray-200 divide-y divide-gray-100">
      <div class="px-6 py-4">
        <h2 class="text-sm font-semibold text-gray-700">Mot de passe</h2>
      </div>

      <form @submit.prevent="savePassword" class="px-6 py-5 space-y-4">
        <FormField label="Mot de passe actuel" label-class="block text-xs font-medium text-gray-600 mb-1" v-slot="{ id }">
          <input :id="id" autocomplete="current-password" v-model="passwordForm.current" type="password" required
            class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
        </FormField>
        <FormField label="Nouveau mot de passe" hint="8 caractères minimum." label-class="block text-xs font-medium text-gray-600 mb-1" v-slot="{ id, describedBy }">
          <input :id="id" autocomplete="new-password" :aria-describedby="describedBy" v-model="passwordForm.next" type="password" required minlength="8"
            class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300" />
        </FormField>
        <div class="flex items-center gap-3">
          <button type="submit" :disabled="passwordSaving"
            class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 disabled:opacity-50 transition-colors">
            {{ passwordSaving ? 'Modification…' : 'Modifier le mot de passe' }}
          </button>
          <span role="status" class="text-sm text-emerald-700">{{ passwordSuccess ? 'Mot de passe modifié.' : '' }}</span>
          <span role="alert" class="text-sm text-red-600">{{ passwordError }}</span>
        </div>
      </form>
    </section>

    <!-- Abonnement -->
    <section class="bg-white rounded-2xl border border-gray-200 divide-y divide-gray-100">
      <div class="px-6 py-4">
        <h2 class="text-sm font-semibold text-gray-700">Abonnement</h2>
      </div>

      <div class="px-6 py-5 flex items-center justify-between gap-4">
        <div>
          <p class="text-sm text-gray-700">
            Statut :
            <span :class="statusClass">{{ statusLabel }}</span>
          </p>
          <p v-if="authStore.user?.subscriptionStatus === 'past_due'" class="text-xs text-amber-800 mt-0.5">
            Votre dernier paiement a échoué. Mettez à jour votre carte dans le portail Stripe pour retrouver l’accès.
          </p>
          <p v-else-if="authStore.user?.subscriptionStatus === 'active'" class="text-xs text-gray-400 mt-0.5">
            Gérez votre carte, vos factures ou annulez depuis le portail Stripe.
          </p>
          <p v-else class="text-xs text-gray-400 mt-0.5">
            Abonnez-vous pour accéder à toutes les fonctionnalités.
          </p>
        </div>

        <RouterLink v-if="!canManageSubscription(authStore.user?.subscriptionStatus)" to="/pricing"
          class="shrink-0 px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors">
          Voir les offres
        </RouterLink>
        <button v-else type="button" @click="openPortal" :disabled="portalLoading"
          class="shrink-0 px-4 py-2 border border-gray-200 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 disabled:opacity-50 transition-colors">
          {{ portalLoading ? 'Redirection…' : 'Gérer mon abonnement' }}
        </button>
      </div>
    </section>

    <!-- Préférences -->
    <section class="bg-white rounded-2xl border border-gray-200 divide-y divide-gray-100">
      <div class="px-6 py-4">
        <h2 class="text-sm font-semibold text-gray-700">Préférences</h2>
      </div>

      <form @submit.prevent="saveProfile('prefs')" class="px-6 py-5 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <FormField label="Année fiscale par défaut" :hint="defaultYearHint" label-class="block text-xs font-medium text-gray-600 mb-1" v-slot="{ id, describedBy }">
            <select :id="id" :aria-describedby="describedBy" v-model="form.defaultYear"
              class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
              <option :value="null">Aucune (automatique)</option>
              <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
            </select>
          </FormField>
          <FormField label="Puissance fiscale par défaut" label-class="block text-xs font-medium text-gray-600 mb-1" v-slot="{ id }">
            <select :id="id" v-model="form.defaultFiscalPower"
              class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-indigo-300">
              <option :value="null">Aucune</option>
              <option v-for="p in fiscalPowers" :key="p" :value="p">{{ p }} CV</option>
            </select>
          </FormField>
        </div>
        <div class="flex items-center gap-3">
          <button type="submit" :disabled="profileSaving"
            class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 disabled:opacity-50 transition-colors">
            {{ profileSaving ? 'Enregistrement…' : 'Enregistrer' }}
          </button>
          <span role="status" class="text-sm text-emerald-700">{{ profileSuccess && profileSection === 'prefs' ? 'Modifications enregistrées.' : '' }}</span>
          <span role="alert" class="text-sm text-red-600">{{ profileSection === 'prefs' ? profileError : '' }}</span>
        </div>
      </form>
    </section>

    <!-- Zone de danger -->
    <section class="bg-white rounded-2xl border border-red-200 divide-y divide-red-100">
      <div class="px-6 py-4">
        <h2 class="text-sm font-semibold text-red-600">Zone de danger</h2>
      </div>

      <div class="px-6 py-5 flex items-center justify-between gap-4">
        <div>
          <p class="text-sm text-gray-700 font-medium">Supprimer mon compte</p>
          <p class="text-xs text-gray-400 mt-0.5">Action irréversible. Toutes vos données seront supprimées.</p>
        </div>
        <button type="button" @click="confirmDelete"
          class="shrink-0 px-4 py-2 bg-red-600 text-white rounded-lg text-sm font-medium hover:bg-red-700 transition-colors">
          Supprimer
        </button>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { reactive, ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'
import { billingApi } from '@/api/billingApi'
import { canManageSubscription } from '@/utils/subscriptionStatus'
import FormField from '@/components/ui/FormField.vue'
import { useConfirm } from '@/composables/useConfirm'
import { useToast } from '@/composables/useToast'

const authStore = useAuthStore()
const router = useRouter()
const { confirm } = useConfirm()
const toast = useToast()

const _nowDate = new Date()
const currentYear = _nowDate.getFullYear()
const isDeclarationSeason = _nowDate.getMonth() < 6
const years = Array.from({ length: 8 }, (_, i) => currentYear - 5 + i)
// Texte d'aide contextuel : pointe vers l'année à déclarer selon la période
const defaultYearHint = isDeclarationSeason
  ? `En période de déclaration, "Automatique" affiche ${currentYear - 1} par défaut.`
  : `Hors période de déclaration, "Automatique" affiche ${currentYear} par défaut.`
const fiscalPowers = [3, 4, 5, 6, 7]

const form = reactive({
  email: authStore.user?.email ?? '',
  defaultYear: authStore.user?.defaultYear ?? null,
  defaultFiscalPower: authStore.user?.defaultFiscalPower ?? null,
})

onMounted(() => {
  if (authStore.user) {
    form.email = authStore.user.email
    form.defaultYear = authStore.user.defaultYear
    form.defaultFiscalPower = authStore.user.defaultFiscalPower
  }
})

// Profil
const profileSaving = ref(false)
const profileSuccess = ref(false)
const profileError = ref('')
// Les deux formulaires (compte, préférences) enregistrent le profil : le message
// s'affiche et s'annonce sous celui qui a été envoyé.
const profileSection = ref<'account' | 'prefs'>('account')

async function saveProfile(section: 'account' | 'prefs') {
  profileSection.value = section
  profileSaving.value = true
  profileSuccess.value = false
  profileError.value = ''
  try {
    await authStore.updateProfile({
      email: form.email,
      defaultYear: form.defaultYear,
      defaultFiscalPower: form.defaultFiscalPower,
    })
    profileSuccess.value = true
    setTimeout(() => { profileSuccess.value = false }, 3000)
  } catch (e: any) {
    profileError.value = e.response?.data?.error ?? 'Une erreur est survenue.'
  } finally {
    profileSaving.value = false
  }
}

// Mot de passe
const passwordForm = reactive({ current: '', next: '' })
const passwordSaving = ref(false)
const passwordSuccess = ref(false)
const passwordError = ref('')

async function savePassword() {
  passwordSaving.value = true
  passwordSuccess.value = false
  passwordError.value = ''
  try {
    await authStore.updatePassword(passwordForm.current, passwordForm.next)
    passwordSuccess.value = true
    passwordForm.current = ''
    passwordForm.next = ''
    setTimeout(() => { passwordSuccess.value = false }, 3000)
  } catch (e: any) {
    passwordError.value = e.response?.data?.error ?? 'Une erreur est survenue.'
  } finally {
    passwordSaving.value = false
  }
}

// Portail Stripe
const portalLoading = ref(false)

async function openPortal() {
  portalLoading.value = true
  try {
    const { url } = await billingApi.openPortal()
    window.location.href = url
  } catch {
    toast.show('Impossible d’ouvrir le portail d’abonnement. Réessayez dans un instant.', 'error', 6000)
  } finally {
    portalLoading.value = false
  }
}

// Statut abonnement
const statusLabel = computed(() => {
  switch (authStore.user?.subscriptionStatus) {
    case 'active': return 'Actif'
    case 'past_due': return 'Paiement en attente'
    case 'canceled': return 'Annulé'
    default: return 'Inactif'
  }
})

const statusClass = computed(() => {
  switch (authStore.user?.subscriptionStatus) {
    case 'active': return 'font-semibold text-emerald-600'
    case 'past_due': return 'font-semibold text-amber-600'
    default: return 'font-semibold text-gray-400'
  }
})

// Suppression
async function confirmDelete() {
  const confirmed = await confirm({
    title: 'Supprimer votre compte ?',
    message: 'Cette action est irréversible : votre compte, vos profils et tous vos frais seront supprimés, et votre abonnement en cours résilié immédiatement.',
    confirmLabel: 'Supprimer mon compte',
  })
  if (!confirmed) return
  try {
    await authStore.deleteAccount()
  } catch {
    toast.show('Votre compte n’a pas pu être supprimé. Réessayez dans un instant.', 'error', 6000)
    return
  }
  router.push('/login')
}
</script>
