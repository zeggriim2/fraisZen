import type { ExpenseType } from '../types/index.ts'

/**
 * Miroir de `ReceiptEligibility` (API) : péage, parking et repas sur facture. Un repas
 * « sans justificatif » est déduit au forfait, trajet et télétravail n'en ont pas besoin.
 */
export function acceptsReceipt(expense: { type: ExpenseType; withoutReceipt?: boolean }): boolean {
  if (expense.type === 'toll' || expense.type === 'parking') return true
  return expense.type === 'meal' && !expense.withoutReceipt
}
