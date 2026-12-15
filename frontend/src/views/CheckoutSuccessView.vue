<template>
  <div class="auth-page min-h-screen bg-gray-50 flex items-center justify-center p-4">
    <div class="auth-card bg-white rounded-2xl border border-gray-200 shadow-sm w-full max-w-sm p-8 text-center">
      <h1 ref="heading" tabindex="-1" class="text-2xl font-bold text-gray-900 focus:outline-none">Paiement reçu</h1>

      <!-- Région toujours présente : le passage de l'attente au délai dépassé est annoncé. -->
      <div role="status" class="mt-4 space-y-4 text-sm text-gray-700">
        <template v-if="waiting">
          <div class="w-8 h-8 mx-auto border-4 border-gray-200 border-t-gray-700 rounded-full animate-spin" aria-hidden="true"></div>
          <p class="font-medium">Activation de votre abonnement en cours…</p>
          <p class="text-gray-500">Cela prend en général quelques secondes. Gardez cette page ouverte.</p>
        </template>
        <template v-else>
          <p class="font-medium">L’activation prend plus de temps que prévu.</p>
          <p>Ne vous abonnez pas une seconde fois : votre accès s’ouvrira dès que Stripe nous aura confirmé le paiement. Vérifiez de nouveau dans quelques minutes.</p>
        </template>
      </div>

      <button v-if="!waiting" type="button" @click="checkAgain" class="primary-action w-full mt-6">
        Vérifier de nouveau
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'
import { usePersonStore } from '@/stores/personStore'
import { useToast } from '@/composables/useToast'
import { waitForActivation } from '@/utils/waitForActivation'

const CHECK_INTERVAL_MS = 2_000
const MAX_WAIT_MS = 60_000

const router = useRouter()
const authStore = useAuthStore()
const personStore = usePersonStore()
const toast = useToast()

const heading = ref<HTMLElement | null>(null)
const waiting = ref(true)
const leave = new AbortController()

async function readStatus() {
  await authStore.fetchMe()
  return authStore.user?.subscriptionStatus
}

async function wait() {
  waiting.value = true
  const result = await waitForActivation(readStatus, {
    intervalMs: CHECK_INTERVAL_MS,
    timeoutMs: MAX_WAIT_MS,
    signal: leave.signal,
  })
  if (result === 'timeout') waiting.value = false
  if (result !== 'active') return

  // Refusé (402) au chargement de l'application : sans cette relecture, le calendrier s'ouvrirait sans profil.
  await personStore.fetchAll()
  toast.show('Votre abonnement est actif. Bienvenue !')
  await router.replace('/calendar')
}

function checkAgain() {
  // Le bouton disparaît pendant l'attente : le focus passe au titre plutôt que de se perdre.
  heading.value?.focus()
  wait()
}

onMounted(wait)
onUnmounted(() => leave.abort())
</script>
