import { after, before, beforeEach, test } from 'node:test'
import assert from 'node:assert/strict'
import { fileURLToPath } from 'node:url'
import { createPinia, setActivePinia } from 'pinia'
import { AxiosError, type InternalAxiosRequestConfig } from 'axios'
import { createServer, type ViteDevServer } from 'vite'

// Le store et le client HTTP réels, chargés par Vite (alias `@/`) ; seul le serveur est simulé.
// Comme l'API, il reconnaît le compte à l'email porté par le jeton.

class MemoryStorage {
  private items = new Map<string, string>()
  getItem(key: string) { return this.items.get(key) ?? null }
  setItem(key: string, value: string) { this.items.set(key, value) }
  removeItem(key: string) { this.items.delete(key) }
}

const globals = globalThis as any
let vite: ViteDevServer
let accountEmail: string

function respond(config: InternalAxiosRequestConfig, status: number, data: unknown) {
  const response = { data, status, statusText: '', headers: {}, config }
  if (status >= 400) throw new AxiosError(`HTTP ${status}`, undefined, config, null, response)
  return response
}

async function fakeApi(config: InternalAxiosRequestConfig) {
  if (config.headers.Authorization !== `Bearer jwt:${accountEmail}`) return respond(config, 401, {})
  if (config.method === 'patch') {
    const { email } = JSON.parse(config.data)
    const changed = email !== accountEmail
    accountEmail = email
    return respond(config, 200, changed ? { success: true, token: `jwt:${email}` } : { success: true })
  }
  return respond(config, 200, { email: accountEmail })
}

async function openStore() {
  setActivePinia(createPinia())
  const { useAuthStore } = await vite.ssrLoadModule('/src/stores/authStore.ts')
  return useAuthStore()
}

const profile = (email: string) => ({ email, defaultYear: 2025, defaultFiscalPower: 5 })

before(async () => {
  vite = await createServer({
    configFile: false,
    root: fileURLToPath(new URL('..', import.meta.url)),
    resolve: { alias: { '@': fileURLToPath(new URL('../src', import.meta.url)) } },
    server: { middlewareMode: true, hmr: false, ws: false, watch: null },
    optimizeDeps: { noDiscovery: true },
    appType: 'custom',
    logLevel: 'error',
  })
  const { default: http } = await vite.ssrLoadModule('/src/api/http.ts')
  http.defaults.adapter = fakeApi
})

after(() => vite.close())

beforeEach(() => {
  accountEmail = 'ancien@example.com'
  globals.localStorage = new MemoryStorage()
  globals.sessionStorage = new MemoryStorage()
  globals.window = { location: { pathname: '/settings', href: '/settings' } }
})

test('changer d’email garde l’utilisateur connecté', async () => {
  localStorage.setItem('jwt_token', 'jwt:ancien@example.com')
  const store = await openStore()

  await store.updateProfile(profile('nouveau@example.com'))

  assert.equal(store.user.email, 'nouveau@example.com')
  assert.equal(store.token, 'jwt:nouveau@example.com')
  assert.equal(localStorage.getItem('jwt_token'), 'jwt:nouveau@example.com')
  assert.equal(sessionStorage.getItem('jwt_token'), null)
  assert.equal(window.location.href, '/settings')
})

test('en impersonation, le jeton de l’admin reste intact', async () => {
  localStorage.setItem('jwt_token', 'jwt:admin@example.com')
  sessionStorage.setItem('jwt_token', 'jwt:ancien@example.com')
  const store = await openStore()

  await store.updateProfile(profile('nouveau@example.com'))

  assert.equal(store.user.email, 'nouveau@example.com')
  assert.equal(sessionStorage.getItem('jwt_token'), 'jwt:nouveau@example.com')
  assert.equal(localStorage.getItem('jwt_token'), 'jwt:admin@example.com')
})

test('sans changement d’email, le jeton ne bouge pas', async () => {
  localStorage.setItem('jwt_token', 'jwt:ancien@example.com')
  const store = await openStore()

  await store.updateProfile(profile('ancien@example.com'))

  assert.equal(store.token, 'jwt:ancien@example.com')
  assert.equal(localStorage.getItem('jwt_token'), 'jwt:ancien@example.com')
})
