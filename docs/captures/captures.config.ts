// Liste des captures du guide. Les identifiants sont repris par les pages de
// `guide/` : `/captures/<id>-desktop.png` et `/captures/<id>-mobile.png`.
// Les actions ne valident jamais un formulaire : on ouvre, on remplit, on photographie.

export type CaptureFormat = 'desktop' | 'mobile'

export type CaptureAction =
  | { click: string }
  | { fill: { selector: string; value: string } }
  | { setInputFiles: { selector: string; file: string } }
  | { waitFor: string }

export interface CaptureSpec {
  id: string
  route: string
  anonymous?: boolean
  actions?: CaptureAction[]
  /** Par défaut, les deux formats. */
  formats?: CaptureFormat[]
  /** Élément amené en haut de la zone de contenu avant la capture (l'application défile dans un conteneur interne). */
  scrollTo?: string
}

// Sélecteurs Playwright (CSS, `role=`, `text=`).
const cell = (date: string) => `[role="gridcell"][data-date="${date}"]`
// Le numéro du jour : cliquer au centre de la case toucherait une pastille de frais ou un bouton d'ajout.
const dayNumber = (date: string) => `${cell(date)} .day-selector > span:first-child`
const DAY_12 = cell('2025-03-12')
const typeOption = (label: string) => `.expense-type-option:has-text("${label}")`

export const captures: CaptureSpec[] = [
  { id: 'calendrier', route: '/calendar', actions: [{ waitFor: DAY_12 }], scrollTo: '.calendar-panel' },
  {
    id: 'jour-panneau',
    route: '/calendar',
    actions: [{ click: dayNumber('2025-03-12') }, { waitFor: '.day-expenses' }],
    scrollTo: '.day-panel',
  },
  {
    id: 'ajout-trajet',
    route: '/calendar',
    actions: [
      { click: 'role=button[name="Déclarer un frais"]' },
      { click: typeOption('Trajet') },
      { waitFor: '.expense-fields' },
    ],
  },
  {
    id: 'ajout-repas',
    route: '/calendar',
    actions: [
      { click: 'role=button[name="Déclarer un frais"]' },
      { click: typeOption('Repas') },
      { waitFor: '.expense-fields' },
    ],
  },
  {
    id: 'copie-journee',
    route: '/calendar',
    actions: [
      { click: dayNumber('2025-03-12') },
      { click: 'role=button[name="Copier cette journée"]' },
      { waitFor: '.brush-banner' },
      { click: dayNumber('2025-03-17') },
      { click: dayNumber('2025-03-18') },
      { click: dayNumber('2025-03-19') },
      { waitFor: '.brush-bar' },
    ],
  },
  {
    id: 'ajout-groupe',
    route: '/calendar',
    actions: [
      { click: 'role=button[name=/Trajets récurrents/]' },
      { waitFor: '.workflow-steps' },
    ],
  },
  {
    id: 'import-csv',
    route: '/calendar',
    actions: [
      { click: 'role=button[name=/Importer un relevé CSV/]' },
      { setInputFiles: { selector: 'input[type="file"]', file: 'fixtures/releve-exemple.csv' } },
      { waitFor: 'text=frais sélectionnés' },
    ],
  },
  { id: 'justificatifs', route: '/receipts', actions: [{ waitFor: '.receipt-document-item' }] },
  {
    id: 'justificatif-detail',
    route: '/receipts',
    actions: [
      { click: '.receipt-document-item:has-text("Autoroutes Exemple")' },
      // Par défaut seuls les passages à traiter sont listés : « Tous » montre aussi le passage rapproché.
      { click: '[aria-label="Filtrer les passages"] >> text=Tous' },
      { waitFor: '[aria-label^="Passage 3"]' },
    ],
    scrollTo: '[aria-label="Filtrer les passages"]',
  },
  { id: 'trajets', route: '/trips' },
  { id: 'personnes', route: '/persons' },
  { id: 'recapitulatif', route: '/summary', actions: [{ waitFor: '.report-breakdown' }] },
  {
    id: 'recapitulatif-forfait',
    route: '/summary',
    actions: [
      { waitFor: '#net-salary' },
      { fill: { selector: '#net-salary', value: '32000' } },
      { waitFor: '#forfait-result >> text=plus avantageux' },
    ],
    scrollTo: '#net-salary',
  },
  { id: 'parametres', route: '/settings' },
  { id: 'offre', route: '/pricing', anonymous: true },
  { id: 'inscription', route: '/register', anonymous: true },
]
