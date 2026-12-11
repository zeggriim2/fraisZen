import { test } from 'node:test'
import assert from 'node:assert/strict'
import { calendarExpenseQuery, createLatestRequest } from '../src/utils/calendarLoad.ts'

interface Deferred<T> {
  promise: Promise<T>
  resolve: (value: T) => void
}

function deferred<T>(): Deferred<T> {
  let resolve!: (value: T) => void
  const promise = new Promise<T>((r) => { resolve = r })
  return { promise, resolve }
}

test('sans personne active, le calendrier ne demande aucun frais', () => {
  assert.equal(calendarExpenseQuery(2025, 0, undefined), null)
})

test('avec une personne active, la requête couvre les semaines complètes du mois', () => {
  // Janvier 2025 : du lundi 30 décembre 2024 au dimanche 2 février 2025.
  assert.deepEqual(calendarExpenseQuery(2025, 0, 'alice'), { from: '2024-12-30', to: '2025-02-02', personId: 'alice' })
})

test('une réponse plus ancienne arrivée en retard n’écrase pas la dernière', async () => {
  const request = createLatestRequest()
  let shown: string[] = []
  async function load(response: Promise<string[]>) {
    const isLatest = request.start()
    const expenses = await response
    if (isLatest()) shown = expenses
  }

  // Première requête (frais d'Alice et de Marc mélangés), puis celle d'Alice seule.
  const mixed = deferred<string[]>()
  const alice = deferred<string[]>()
  const first = load(mixed.promise)
  const second = load(alice.promise)

  alice.resolve(['alice-trajet'])
  await second
  mixed.resolve(['alice-trajet', 'marc-trajet'])
  await first

  assert.deepEqual(shown, ['alice-trajet'])
})
