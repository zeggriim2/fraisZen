# Frontend

## Frontend

Organisation principale :

```text
frontend/src/
  api/          Clients Axios typés
  stores/       Stores Pinia
  views/        Pages Vue Router
  components/   Composants réutilisables
  composables/  Logique Vue réutilisable
  types/        Types TypeScript partagés
  utils/        Helpers de formatage et erreurs API
```

### Clients API

- `authApi.ts` ;
- `personApi.ts` ;
- `favoriteRouteApi.ts` ;
- `expenseApi.ts` ;
- `billingApi.ts` ;
- `adminApi.ts` ;
- `http.ts` pour l’instance Axios commune.

`http.ts` ajoute le token JWT et réagit aux erreurs d’accès (règles dans `errorRedirect.ts`) :

- HTTP 402 : redirection vers `/pricing`, sauf si l’utilisateur y est déjà ou attend l’activation de son abonnement (`/checkout/success`) ;
- HTTP 401 : suppression du token et redirection vers `/login`, sauf pour la requête `/auth/login` (identifiants refusés), dont l’erreur s’affiche dans le formulaire.

En production, l’application est servie sous `/app/` : ne jamais comparer `window.location.pathname` à une route sans retirer `import.meta.env.BASE_URL`.

### Système visuel et composants communs

`DESIGN.md` (à la racine) décrit le système visuel : couleurs, texte, boutons, champs, cartes et règles de contraste. Les classes communes (`.primary-action`, `.quiet-button`, `.icon-button`, `.has-focus-ring`…) sont définies dans `assets/main.css` et `assets/workspace.css`.

Composants à réutiliser plutôt que de réécrire leur logique :

| Composant | Rôle |
|---|---|
| `components/ui/FormField.vue` | Libellé, aide et erreur reliés au champ (`useId`, `for`, `aria-describedby`). Le slot reçoit `id`, `describedBy` et `invalid` |
| `components/ui/FormError.vue` | Erreur de formulaire dans une région `role="alert"` toujours présente, donc annoncée |
| `composables/useConfirm.ts` + `ConfirmHost.vue` | Remplace `window.confirm()` : `await confirm({ title, message })` ouvre une fenêtre `alertdialog` accessible et renvoie un booléen |
| `components/ui/BaseModal.vue` | Fenêtre modale : focus initial, Tab contenu, Échap (ignoré quand un champ l’a déjà traité avec `preventDefault`) |
| `composables/useToast.ts` + `ToastContainer.vue` | Messages temporaires, annoncés (`role="alert"` pour les erreurs, `role="status"` sinon) |
| `components/ui/AddressAutocompleteInput.vue` | Combobox d’adresse utilisable au clavier (modèle APG) |

Helpers :

- `utils/formatting.ts` : `fmtEur` et `fmtNumber`, au format `fr-FR` (ne pas utiliser `toFixed` pour l’affichage) ;
- `utils/bareme.ts` : libellés et formules du détail du barème (`travel.breakdown`) ;
- `utils/subscriptionStatus.ts` : libellés, couleurs et statuts modifiables des abonnements, partagés par les vues admin ;
- `utils/waitForActivation.ts` : relit le statut du compte après un paiement, jusqu’à `active` ou jusqu’au délai maximal ;
- `utils/apiError.ts` : message d’erreur lisible à partir d’une réponse Axios.

Chaque route déclare un `meta.title` : le routeur l’utilise pour le titre de l’onglet (« Page · FraisZen »). Chaque page a un seul `h1`.

### Stores Pinia

- `authStore` : utilisateur courant, session, login/register/logout ;
- `personStore` : personnes ;
- `expenseStore` : dépenses et résumé ;
- `favoriteRouteStore` : trajets favoris.

### Vues principales

- `/login`, `/register`, `/forgot-password`, `/reset-password` ;
- `/calendar` ;
- `/summary` ;
- `/trips` ;
- `/persons` ;
- `/settings` ;
- `/pricing` ;
- `/checkout/success` : retour de Stripe après un paiement, sans le menu (`meta.bare`) ; attend l’activation puis ouvre le calendrier ;
- `/admin/*`.

Le routeur protège les routes privées par présence du token JWT et protège les routes admin par `ROLE_ADMIN`.

