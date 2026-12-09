export type ExpenseType = 'travel' | 'remote_work' | 'toll' | 'meal' | 'parking'
export type VehicleType = 'car' | 'motorcycle' | 'moped'

export interface Person {
  id: string
  firstName: string
  lastName: string
  fullName: string
  email: string | null
  favorite: boolean
  createdAt: string
}

export interface BaseExpense {
  id: string
  personId: string
  type: ExpenseType
  typeLabel: string
  date: string
  description: string | null
  seriesId: string | null
  amount: number
  receiptFilename: string | null
  receiptMimeType: string | null
  receiptOcrData: ReceiptOcrData | null
  receiptUploadedAt: string | null
  createdAt: string
}

export interface ReceiptOcrData {
  status: 'completed' | 'empty' | 'unavailable'
  merchant: string | null
  date: string | null
  amount: number | null
  rawText: string
}

export interface ReceiptVaultItem {
  id: string
  date: string
  type: ExpenseType
  typeLabel: string
  description: string | null
  amount: number
  receiptFilename: string | null
  receiptMimeType: string | null
  receiptOcrData: ReceiptOcrData | null
  receiptUploadedAt: string | null
}

export interface ReceiptVault {
  personId: string
  year: number
  total: number
  withReceipt: number
  missing: number
  filtered: number
  page: number
  pageSize: number
  hasMore: boolean
  items: ReceiptVaultItem[]
}

export type ReceiptAnalysisStatus = 'pending' | 'processing' | 'completed' | 'failed'
export type ReceiptMatchStatus = 'suggested' | 'confirmed' | 'rejected'
export interface ReceiptMatch { id: string; expenseId: string; confidence: number; status: ReceiptMatchStatus; reasons: string[]; reviewedAt: string | null; expense: ReceiptExpenseSummary | null }
export interface ReceiptExpenseSummary { id: string; date: string; amount: number; description: string | null }
export interface ReceiptExpenseCandidate extends ReceiptExpenseSummary { departure: string | null; arrival: string | null; score: number; reasons: string[] }
export interface ReceiptLine { id: string; lineNumber: number; date: string; departure: string | null; arrival: string | null; amountHt: number | null; amountTtc: number; distanceKm: number | null; rawText: string; matches: ReceiptMatch[] }
export interface ReceiptDocument { id: string; personId: string; filename: string; mimeType: string; status: ReceiptAnalysisStatus; supplier: string | null; invoiceNumber: string | null; invoiceDate: string | null; periodStart: string | null; periodEnd: string | null; totalAmount: number | null; errorMessage: string | null; createdAt: string; analyzedAt: string | null; lines?: ReceiptLine[] }
export interface ReceiptDocumentPage { total: number; page: number; pageSize: number; hasMore: boolean; items: ReceiptDocument[] }

export interface TravelExpense extends BaseExpense {
  type: 'travel'
  departure: string | null
  arrival: string | null
  distanceKm: number
  vehiclePower: number | null
  roundTrip: boolean
  vehicleType: VehicleType
  isElectric: boolean
}

export interface RemoteWorkExpense extends BaseExpense {
  type: 'remote_work'
}

export interface TollExpense extends BaseExpense {
  type: 'toll'
  tollAmount: number
  departure: string | null
  arrival: string | null
}

export interface MealExpense extends BaseExpense {
  type: 'meal'
  mealAmount: number
  homeMealValue: number
  employerTicketContribution: number
  withoutReceipt: boolean
}

export interface ParkingExpense extends BaseExpense {
  type: 'parking'
  parkingAmount: number
  location: string | null
}

export type Expense = TravelExpense | RemoteWorkExpense | TollExpense | MealExpense | ParkingExpense

export interface ExpenseSummary {
  personId: string
  year: number
  travel: { trips: TripData[]; totalKm: number; deduction: number; breakdown: TravelBreakdown[] }
  remoteWork: { days: number; dailyAllowance: number; deduction: number }
  toll: { entries: number; deduction: number }
  meal: { entries: number; homeMealValue: number; deduction: number }
  parking: { entries: number; deduction: number }
  total: number
  standardDeduction: StandardDeduction
}

/** Calcul du barème kilométrique pour un véhicule, tel qu'appliqué par le serveur. */
export interface TravelBreakdown {
  vehicleType: VehicleType
  vehiclePower: number
  /** CV du barème voiture (3 à 7) ou groupe moto (1, 3, 6) ; null pour un cyclomoteur. */
  baremePower: number | null
  isElectric: boolean
  totalKm: number
  tranche: 1 | 2 | 3
  rate: number
  fixed: number
  electricMultiplier: number
  deduction: number
}

/** Déduction forfaitaire de 10 % : bornes de l'année (ou de la dernière année publiée). */
export interface StandardDeduction {
  rate: number
  minimum: number
  maximum: number
  referenceYear: number
}

export interface TripData {
  distanceKm: number
  vehiclePower: number | null
  vehicleType: VehicleType
  isElectric: boolean
  date: string
  departure: string | null
  arrival: string | null
  description: string | null
  roundTrip: boolean
  /** Part de la déduction du véhicule revenant à ce trajet (prorata des km), calculée par le serveur. */
  deduction: number
}

export type CreateExpenseDto =
  | { type: 'travel'; personId: string; date: string; distanceKm: number; vehiclePower?: number; vehicleType?: VehicleType; isElectric?: boolean; departure?: string; arrival?: string; description?: string; roundTrip?: boolean }
  | { type: 'remote_work'; personId: string; date: string; description?: string }
  | { type: 'toll'; personId: string; date: string; amount: number; departure?: string; arrival?: string; description?: string }
  | { type: 'meal'; personId: string; date: string; mealAmount: number; employerTicketContribution?: number; withoutReceipt?: boolean; description?: string }
  | { type: 'parking'; personId: string; date: string; amount: number; location?: string; description?: string }

// Note : le PATCH backend utilise `amount` (pas `tollAmount`/`parkingAmount`) pour les mises à jour
export type UpdateExpenseDto =
  | Partial<Pick<TravelExpense, 'date' | 'distanceKm' | 'vehiclePower' | 'vehicleType' | 'isElectric' | 'departure' | 'arrival' | 'description' | 'roundTrip'>>
  | (Partial<Pick<TollExpense, 'date' | 'departure' | 'arrival' | 'description'>> & { amount?: number })
  | (Partial<Pick<ParkingExpense, 'date' | 'location' | 'description'>> & { amount?: number })
  | Partial<Pick<MealExpense, 'date' | 'mealAmount' | 'employerTicketContribution' | 'withoutReceipt' | 'description'>>
  | Partial<Pick<RemoteWorkExpense, 'date' | 'description'>>

export interface FavoriteRoute {
  id: string
  personId: string
  name: string
  departure: string
  arrival: string
  vehicleType: VehicleType
  vehiclePower: number | null
  isElectric: boolean
  roundTrip: boolean
  createdAt: string
}

export type CreateFavoriteRouteDto = Omit<FavoriteRoute, 'id' | 'personId' | 'createdAt'>
