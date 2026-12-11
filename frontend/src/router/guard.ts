export type RouteMeta = { public?: boolean; anonymous?: boolean }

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
export function showsAppShell(meta: RouteMeta, hasToken: boolean): boolean {
  if (meta.public) return false
  if (meta.anonymous) return hasToken
  return true
}
