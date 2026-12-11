/**
 * Brouillon du frais créé par « Dupliquer » : mêmes détails, même date que le frais copié.
 * La fenêtre ne permet pas de changer la date : la date du jour enverrait le double hors du
 * mois affiché, voire sur une autre année fiscale (autres montants de repas). Pour d'autres
 * jours, la copie de journée (mode pinceau) est faite pour ça.
 */
export function duplicateDraft<T extends { date: string }>(source: T): { date: string; prefill: T } {
  return { date: source.date, prefill: source }
}
