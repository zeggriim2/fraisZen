<template>
  <div class="auth-page">
    <div class="auth-card">
      <div class="mb-8 text-center">
        <div class="auth-card-head"><span class="auth-brand">f.</span><ThemeToggle /></div>
        <h1 class="text-2xl font-bold text-gray-900">Vos frais, enfin sous contrôle.</h1>
        <p class="text-sm text-gray-500 mt-2">Préparez votre déclaration avec sérénité.</p>
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <FormField label="Email" v-slot="{ id }">
          <input :id="id" v-model="email" type="email" required autocomplete="email"
            class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500"
            placeholder="vous@exemple.fr" />
        </FormField>
        <FormField label="Mot de passe" v-slot="{ id }">
          <input :id="id" v-model="password" type="password" required autocomplete="current-password"
            class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500" />
        </FormField>

        <FormError :message="error" />

        <button type="submit" :disabled="loading"
          class="w-full py-2.5 px-4 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 disabled:opacity-50 transition-colors">
          {{ loading ? 'Connexion…' : 'Se connecter' }}
        </button>
      </form>

      <p class="mt-4 text-center text-sm text-gray-500">
        <RouterLink to="/forgot-password" class="text-indigo-600 font-medium hover:text-indigo-700">Mot de passe oublié ?</RouterLink>
      </p>

      <p class="mt-2 text-center text-sm text-gray-500">
        Pas encore de compte ?
        <RouterLink to="/register" class="text-indigo-600 font-medium hover:text-indigo-700">S'inscrire</RouterLink>
      </p>

      <p class="mt-2 text-center text-sm text-gray-500">
        <a href="/aide/" class="text-indigo-600 font-medium hover:text-indigo-700">Découvrir FraisZen</a>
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
import ThemeToggle from '@/components/ui/ThemeToggle.vue'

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
    await authStore.login(email.value, password.value)
    router.push(safeRedirect(route.query.redirect))
  } catch {
    error.value = 'Email ou mot de passe incorrect.'
  } finally {
    loading.value = false
  }
}
</script>
