const eurFormatter = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' })

export function fmtEur(value: number): string {
  return eurFormatter.format(value)
}

const numberFormatters = new Map<string, Intl.NumberFormat>()

/** Nombre au format français (virgule décimale, espace fine pour les milliers). */
export function fmtNumber(value: number, maximumFractionDigits = 0, minimumFractionDigits = 0): string {
  const key = `${minimumFractionDigits}|${maximumFractionDigits}`
  let formatter = numberFormatters.get(key)
  if (!formatter) {
    formatter = new Intl.NumberFormat('fr-FR', { minimumFractionDigits, maximumFractionDigits })
    numberFormatters.set(key, formatter)
  }
  return formatter.format(value)
}
