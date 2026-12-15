export type ActivationResult = 'active' | 'timeout' | 'aborted'

export interface ActivationWaitOptions {
  intervalMs: number
  timeoutMs: number
  signal?: AbortSignal
}

// Se résout après `ms`, ou dès l'abandon : le minuteur ne survit jamais à la page.
function pause(ms: number, signal?: AbortSignal): Promise<void> {
  return new Promise(resolve => {
    if (signal?.aborted) return resolve()
    const done = () => {
      clearTimeout(timer)
      signal?.removeEventListener('abort', done)
      resolve()
    }
    const timer = setTimeout(done, ms)
    signal?.addEventListener('abort', done)
  })
}

/**
 * Après un paiement, l'abonnement n'est actif qu'une fois le webhook Stripe traité. Relit le statut
 * du compte jusqu'à `active` ou jusqu'au délai maximal, qui tient même si une lecture ne répond pas.
 * Une lecture en erreur compte comme « pas encore actif ».
 */
export async function waitForActivation(
  readStatus: () => Promise<string | null | undefined>,
  { intervalMs, timeoutMs, signal }: ActivationWaitOptions,
): Promise<ActivationResult> {
  const deadline = Date.now() + timeoutMs

  while (!signal?.aborted) {
    const status = await Promise.race([
      readStatus().catch(() => null),
      pause(deadline - Date.now(), signal),
    ])
    if (signal?.aborted) break
    if (status === 'active') return 'active'

    const remaining = deadline - Date.now()
    if (remaining <= 0) return 'timeout'
    await pause(Math.min(intervalMs, remaining), signal)
  }
  return 'aborted'
}
