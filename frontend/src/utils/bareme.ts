import type { TravelBreakdown } from '@/types'
import { fmtNumber } from '@/utils/formatting'

const MOTORCYCLE_GROUPS: Record<number, string> = { 1: '1 ou 2 CV', 3: '3 à 5 CV', 6: 'plus de 5 CV' }

/** « Voiture 5 CV électrique », « Moto 3 à 5 CV », « Cyclomoteur ». */
export function breakdownVehicleLabel(b: TravelBreakdown): string {
  if (b.vehicleType === 'moped') return 'Cyclomoteur'
  if (b.vehicleType === 'motorcycle') return `Moto ${MOTORCYCLE_GROUPS[b.baremePower ?? 3] ?? `${b.baremePower} CV`}`
  const electric = b.isElectric ? ' électrique' : ''
  if (b.vehiclePower === b.baremePower) return `Voiture ${b.vehiclePower} CV${electric}`
  // Puissance déclarée hors des bornes du barème (3 à 7 CV) : on garde la puissance réelle pour distinguer les véhicules.
  const row = b.baremePower === 7 ? '7 CV et plus' : '3 CV et moins'
  return `Voiture ${b.vehiclePower || '?'} CV${electric} (barème ${row})`
}

/** « 10 000 km × 0,357 €/km + 1 395 € (tranche 2) », suivi de la majoration électrique si elle s'applique. */
export function breakdownFormula(b: TravelBreakdown): string {
  let formula = `${fmtNumber(b.totalKm)} km × ${fmtNumber(b.rate, 3)} €/km`
  if (b.fixed > 0) formula += ` + ${fmtNumber(b.fixed)} €`
  formula += ` (tranche ${b.tranche})`
  if (b.electricMultiplier !== 1) formula += `, majoré de ${fmtNumber((b.electricMultiplier - 1) * 100)} % (électrique)`
  return formula
}
