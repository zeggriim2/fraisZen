// `bare` : page réservée aux connectés, mais affichée sans la coque (menu, en-tête).
export type RouteMeta = { public?: boolean; anonymous?: boolean; bare?: boolean }

export type NavigationDecision =
  | { kind: 'allow' }
  | { kind: 'route'; path: string }
  | { kind: 'external'; href: string }

// Décide de la navigation avant le contrôle du rôle admin (fait après fetchMe dans le routeur).
export function decideNavigation(path: string, meta: RouteMeta, hasToken: boolean): NavigationDecision {
  if (path === '/') {
    return hasToken ? { kind: 'route', path: '/calendar' } : { kind: 'external', href: '/aide/' }
  }
  if (!meta.public && !meta.anonymous && !hasToken) return { kind: 'route', path: '/login' }
  return { kind: 'allow' }
}

// Une route « anonymous » garde la coque de l'application seulement si l'utilisateur est connecté.
// `resolved` est faux tant que la première navigation n'a pas abouti : `meta` est alors vide et ne dit rien
// de la page demandée, donc seul un utilisateur connecté voit la coque.
export function showsAppShell(meta: RouteMeta, hasToken: boolean, resolved: boolean): boolean {
  if (!resolved) return hasToken
  if (meta.public || meta.bare) return false
  if (meta.anonymous) return hasToken
  return true
}
