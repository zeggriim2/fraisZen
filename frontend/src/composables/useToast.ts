import { ref } from 'vue'

export type ToastVariant = 'success' | 'error' | 'info'

export interface ToastAction {
  label: string
  run: () => void | Promise<void>
}

interface Toast {
  id: number
  message: string
  variant: ToastVariant
  action?: ToastAction
}

const toasts = ref<Toast[]>([])
let nextId = 0

export function useToast() {
  function show(message: string, variant: ToastVariant = 'success', duration = 3500, action?: ToastAction) {
    const id = ++nextId
    toasts.value.push({ id, message, variant, action })
    setTimeout(() => dismiss(id), duration)
  }

  function dismiss(id: number) {
    const idx = toasts.value.findIndex(t => t.id === id)
    if (idx !== -1) toasts.value.splice(idx, 1)
  }

  /** Ferme le toast puis exécute son action. */
  async function runAction(id: number) {
    const action = toasts.value.find(t => t.id === id)?.action
    dismiss(id)
    if (action) await action.run()
  }

  return { toasts, show, dismiss, runAction }
}
