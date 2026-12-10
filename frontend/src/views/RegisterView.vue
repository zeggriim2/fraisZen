<template>
  <div class="auth-page min-h-screen bg-gray-50 flex items-center justify-center p-4">
    <div class="auth-card bg-white rounded-2xl border border-gray-200 shadow-sm w-full max-w-sm p-8">
      <div class="mb-8 text-center">
        <span class="auth-brand">f.</span><h1 class="text-2xl font-bold text-gray-900">Créez votre espace.</h1>
        <p class="text-sm text-gray-500 mt-1">Vos frais professionnels, enfin bien organisés</p>
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <FormField label="Email" v-slot="{ id }">
          <input :id="id" v-model="email" type="email" required autocomplete="email"
            class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500"
            placeholder="vous@exemple.fr" />
        </FormField>
        <FormField label="Mot de passe" hint="8 caractères minimum." v-slot="{ id, describedBy }">
          <input :id="id" :aria-describedby="describedBy" v-model="password" type="password" required autocomplete="new-password" minlength="8"
            class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500" />
        </FormField>

        <FormError :message="error" />

        <button type="submit" :disabled="loading"
          class="w-full py-2.5 px-4 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 disabled:opacity-50 transition-colors">
          {{ loading ? 'Création…' : 'Créer mon compte' }}
        </button>
      </form>

      <p class="mt-6 text-center text-sm text-gray-500">
        Déjà un compte ?
        <RouterLink to="/login" class="text-indigo-600 font-medium hover:text-indigo-700">Se connecter</RouterLink>
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import FormField from '@/components/ui/FormField.vue'
import FormError from '@/components/ui/FormError.vue'
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { safeRedirect } from '@/utils/safeRedirect'
import { useAuthStore } from '@/stores/authStore'

const authStore = useAuthStore()
const router = useRouter()
const route = useRoute()
const email = ref('')
const password = ref('')
const loading = ref(false)
const error = ref('')

async function submit() {
  error.value = ''
  loading.value = true
  try {
    await authStore.register(email.value, password.value)
    router.push(safeRedirect(route.query.redirect))
  } catch (e: any) {
    error.value = e.response?.data?.error ?? 'Une erreur est survenue.'
  } finally {
    loading.value = false
  }
}
</script>
