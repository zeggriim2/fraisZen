<template>
  <div class="auth-page min-h-screen bg-gray-50 flex items-center justify-center p-4">
    <div class="auth-card bg-white rounded-2xl border border-gray-200 shadow-sm w-full max-w-sm p-8">
      <div class="mb-8 text-center">
        <h1 class="text-2xl font-bold text-gray-900">Mot de passe oublié</h1>
        <p class="text-sm text-gray-500 mt-1">Saisissez votre email pour recevoir un lien de réinitialisation.</p>
      </div>

      <form v-if="!sent" @submit.prevent="submit" class="space-y-4">
        <FormField label="Email" v-slot="{ id }">
          <input :id="id" v-model="email" type="email" required autocomplete="email"
            class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500"
            placeholder="vous@exemple.fr" />
        </FormField>

        <FormError :message="error" />

        <button type="submit" :disabled="loading"
          class="w-full py-2.5 px-4 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 disabled:opacity-50 transition-colors">
          {{ loading ? 'Envoi…' : 'Envoyer le lien' }}
        </button>
      </form>

      <div v-else ref="successBlock" tabindex="-1" role="status" class="text-center focus:outline-none space-y-3">
        <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto">
          <svg aria-hidden="true" class="w-6 h-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
          </svg>
        </div>
        <p class="text-sm text-gray-700">
          Si un compte existe pour <strong>{{ email }}</strong>, vous recevrez un email avec un lien valable 24 heures.
        </p>
      </div>

      <p class="mt-6 text-center text-sm text-gray-500">
        <RouterLink to="/login" class="text-indigo-600 font-medium hover:text-indigo-700">Retour à la connexion</RouterLink>
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import FormField from '@/components/ui/FormField.vue'
import FormError from '@/components/ui/FormError.vue'
import { nextTick, ref } from 'vue'
import { authApi } from '@/api/authApi'

const email = ref('')
const loading = ref(false)
const error = ref('')
const successBlock = ref<HTMLElement | null>(null)
const sent = ref(false)

async function submit() {
  error.value = ''
  loading.value = true
  try {
    await authApi.forgotPassword(email.value)
    sent.value = true
    // Le formulaire disparaît : le focus passe au message de confirmation.
    await nextTick()
    successBlock.value?.focus()
  } catch {
    error.value = 'Une erreur est survenue. Veuillez réessayer.'
  } finally {
    loading.value = false
  }
}
</script>
