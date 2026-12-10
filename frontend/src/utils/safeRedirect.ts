// N'accepte qu'un chemin interne (« /xxx »), jamais une URL externe ni « // » ou « /\ ».
export function safeRedirect(value: unknown, fallback = '/'): string {
  if (typeof value !== 'string' || !value.startsWith('/')) return fallback
  if (value[1] === '/' || value[1] === '\\') return fallback
  return value
}
