function toDateStr(d: Date): string {
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

export interface CalendarExpenseQuery {
  from: string
  to: string
  personId: string
}

/**
 * Frais à charger pour le mois affiché (semaines complètes, du lundi au dimanche).
 * Sans personne active, rien : une requête sans `personId` renverrait les frais de toutes
 * les personnes du compte, mélangés dans le calendrier.
 */
export function calendarExpenseQuery(year: number, month: number, personId: string | undefined): CalendarExpenseQuery | null {
  if (!personId) return null
  const start = new Date(year, month, 1)
  start.setDate(start.getDate() - (start.getDay() + 6) % 7)
  const end = new Date(year, month + 1, 0)
  end.setDate(end.getDate() + (7 - end.getDay()) % 7)
  return { from: toDateStr(start), to: toDateStr(end), personId }
}

/**
 * Ne laisse écrire que la dernière requête lancée : une réponse plus ancienne qui arrive
 * après (changement de mois ou de personne pendant le chargement) est ignorée.
 */
export function createLatestRequest() {
  let current = 0
  return {
    /** Démarre une requête ; la fonction renvoyée dit si elle est toujours la dernière. */
    start(): () => boolean {
      const id = ++current
      return () => id === current
    },
  }
}
