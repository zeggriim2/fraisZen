import { shallowRef } from 'vue'

export interface ConfirmOptions {
  title: string
  message: string
  confirmLabel?: string
  cancelLabel?: string
  variant?: 'danger' | 'default'
}

interface PendingConfirm extends ConfirmOptions {
  resolve: (confirmed: boolean) => void
}

// Une seule fenêtre de confirmation à la fois, rendue par ConfirmHost dans App.vue.
const pending = shallowRef<PendingConfirm | null>(null)

/** Remplace `window.confirm()` par une fenêtre accessible (alertdialog). */
export function useConfirm() {
  function confirm(options: ConfirmOptions): Promise<boolean> {
    pending.value?.resolve(false)
    return new Promise(resolve => {
      pending.value = { ...options, resolve }
    })
  }

  function settle(confirmed: boolean) {
    const current = pending.value
    pending.value = null
    current?.resolve(confirmed)
  }

  return { pending, confirm, settle }
}
