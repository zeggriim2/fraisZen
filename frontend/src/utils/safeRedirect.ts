// N'accepte qu'un chemin interne (« /xxx »), jamais une URL externe ni « // » ou « /\ ».
export function safeRedirect(value: unknown, fallback = '/'): string {
  if (typeof value !== 'string' || !value.startsWith('/')) return fallback
  if (value[1] === '/' || value[1] === '\\') return fallback
  // Caractères de contrôle (« /\t/evil.com ») et « / » ou « \ » encodés (« /%2F%2Fevil.com »).
  if (/[\x00-\x1f\x7f]/.test(value) || /^\/(%2f|%5c)/i.test(value)) return fallback
  return value
}
