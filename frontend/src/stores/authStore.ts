import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import { authApi, type AuthUser, type UpdateProfilePayload } from '@/api/authApi'

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(sessionStorage.getItem('jwt_token') ?? localStorage.getItem('jwt_token'))
  const user = ref<AuthUser | null>(null)

  const isAuthenticated = computed(() => !!token.value)

  async function login(email: string, password: string): Promise<void> {
    const data = await authApi.login(email, password)
    token.value = data.token
    localStorage.setItem('jwt_token', data.token)
    await fetchMe()
  }

  async function register(email: string, password: string): Promise<void> {
    await authApi.register(email, password)
    await login(email, password)
  }

  async function fetchMe(): Promise<void> {
    if (!token.value) return
    user.value = await authApi.me()
  }

  // En impersonation, le jeton vit dans `sessionStorage` et `localStorage` garde celui de l'admin :
  // le nouveau jeton remplace celui qui est utilisé, sans toucher à l'autre.
  function replaceToken(newToken: string): void {
    const storage = sessionStorage.getItem('jwt_token') !== null ? sessionStorage : localStorage
    storage.setItem('jwt_token', newToken)
    token.value = newToken
  }

  async function updateProfile(payload: UpdateProfilePayload): Promise<void> {
    const { token: newToken } = await authApi.updateProfile(payload)
    if (newToken) replaceToken(newToken)
    await fetchMe()
  }

  async function updatePassword(currentPassword: string, newPassword: string): Promise<void> {
    await authApi.updatePassword(currentPassword, newPassword)
  }

  async function deleteAccount(): Promise<void> {
    await authApi.deleteAccount()
    logout()
  }

  function logout(): void {
    token.value = null
    user.value = null
    localStorage.removeItem('jwt_token')
    sessionStorage.removeItem('jwt_token')
  }

  return { token, user, isAuthenticated, login, register, fetchMe, updateProfile, updatePassword, deleteAccount, logout }
})
