import axios from 'axios'
import { redirectForError } from './errorRedirect'

const http = axios.create({ baseURL: '/api' })

http.interceptors.request.use(config => {
  const token = sessionStorage.getItem('jwt_token') ?? localStorage.getItem('jwt_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

http.interceptors.response.use(
  undefined,
  err => {
    const target = redirectForError(
      err.response?.status,
      err.config?.url,
      window.location.pathname,
      import.meta.env.BASE_URL,
    )
    if (target === '/login') {
      // Les deux stockages : un jeton d'impersonation expiré ferait sinon boucler la page de connexion.
      localStorage.removeItem('jwt_token')
      sessionStorage.removeItem('jwt_token')
    }
    if (target) window.location.href = target
    return Promise.reject(err)
  }
)

export default http
