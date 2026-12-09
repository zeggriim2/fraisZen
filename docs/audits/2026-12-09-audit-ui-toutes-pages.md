# Audit UI — toutes les pages (9 décembre 2026)

Base : `develop` au commit `9dfefa9` (après la fusion de la PR #104, calendrier).
Outils : Impeccable (`audit` + détecteur), ui-ux-pro-max, 6 relecteurs de code en parallèle, mesures dans le navigateur
(thèmes clair et sombre, 375 px / ~500 px / 1280 px). Aucun fichier de l'app n'a été modifié.

Pages couvertes : Calendrier (déjà corrigé, contrôle seulement), Récapitulatif, Justificatifs, Trajets, Profils,
Paramètres, Tarifs, Connexion / Inscription / Mot de passe oublié / Réinitialisation, Admin (tableau de bord,
utilisateurs, fiche utilisateur, config fiscale, barèmes), coque de l'app (menu, en-tête, toasts), modales
(déclarer un frais, trajets récurrents, import CSV, confirmation).

Non couvert au rendu : pages de connexion (il aurait fallu vous déconnecter ; audit du code seulement),
fiche utilisateur admin, modales trajets récurrents et import CSV (code seulement), gestes tactiles réels.

## Score

| # | Dimension | Score | Constat principal |
|---|-----------|-------|-------------------|
| 1 | Accessibilité | 1/4 | Libellés non reliés aux champs dans presque tous les formulaires ; import CSV impossible au clavier ; messages jamais annoncés |
| 2 | Performance | 3/4 | Rien de bloquant : courses entre requêtes, double chargement, liste admin paginée en PHP (N+1) |
| 3 | Thème | 2/4 | Système de tokens solide, mais nuance -600 absente en sombre, `--border-color` non défini, couleurs en dur |
| 4 | Responsive | 2/4 | Pas de défilement horizontal, mais tableau Trajets coupé en mobile et 66 tailles de texte entre 8 et 11 px |
| 5 | Intégrité | 1/4 | Montants fiscaux faux ou incohérents entre pages ; 4 styles de bouton principal ; CSS mort en double |
| **Total** | | **9/20** | **Faible : chantier important** |

Pour comparaison, le calendrier seul était à 11/20 avant correction.

## Verdict d'intégrité : échec

Le socle est bon (tokens RGB, `tailwind.config.js` qui fait suivre le thème aux classes `gray`/`indigo`/`white`,
`BaseModal` exemplaire, focus visible global, `prefers-reduced-motion`). Mais les pages ont été construites à des
époques différentes : les plus anciennes (Trajets, admin, pages de connexion) gardent l'ancienne palette et des
classes Tailwind écrasées par des sélecteurs globaux, et deux pages recalculent côté navigateur des montants fiscaux
qui contredisent le serveur. Le détecteur Impeccable ne remonte que 3 alertes (titres indigo sur Trajets et admin,
1 faux positif) : les problèmes sont surtout structurels, pas des clichés visuels.

## Synthèse

- 1 P0, environ 35 P1, environ 45 P2, quelques P3 (après dédoublonnage entre relecteurs).
- Les 5 plus importants :
  1. **[P0] Import CSV impossible au clavier** — la zone de dépôt est un `div` cliquable et l'input est masqué.
  2. **[P1] Montants fiscaux faux** — Trajets utilise un barème périmé (déduction ~14 % trop basse par rapport au
     récap, au PDF et au CSV) ; le comparatif « forfait 10 % » demande le salaire brut au lieu du net imposable et
     applique le plafond 2024 à toutes les années.
  3. **[P1] Formulaires sans libellés reliés** — connexion, inscription, paramètres, profils, modales, admin :
     les lecteurs d'écran n'annoncent que le placeholder, ou rien pour les mots de passe.
  4. **[P1] Thème sombre cassé par endroits** — carte du total annuel (texte blanc sur dégradé presque blanc),
     boutons principaux invisibles (connexion, tarifs, admin), toutes les classes `*-600` restent en couleur claire.
  5. **[P1] Justificatifs sans bordures** — `--border-color` n'existe pas : boutons « Ignorer / Détacher »,
     cartes et champ de recherche n'ont aucun contour visible.

## Constats détaillés

### P0

- **Import CSV impossible au clavier** — `components/expense/CsvImportModal.vue:10-19` — Accessibilité, WCAG 2.1.1.
  Remplacer le `div` par un `<label>` autour d'un input `sr-only` avec anneau de focus, ou un `<button>`.

### P1 — Intégrité métier (chiffres affichés)

- **Barème périmé sur Trajets** — `views/TripDetailView.vue:119-178` : 0,548 €/km (5 CV) au lieu de 0,636
  (`BaremeKilometriqueProvider.php`), barème moto ignoré. Prendre les montants de l'API, supprimer `BAREME`.
- **Comparatif forfait 10 % trompeur** — `views/SummaryView.vue:46, 237-244` : « Salaire brut » au lieu du net
  imposable, plafond 2024 figé, minimum légal ignoré, égalité affichée comme « Forfait plus avantageux de 0,00 € ».
- **Détail du barème calculé côté navigateur** — `SummaryView.vue:250-290` : regroupement par CV différent du serveur,
  libellés bruts (« motorcycle 3 CV »), majoration électrique absente des lignes. Faire renvoyer le détail par l'API.
- **Prix annuel contradictoire** — `views/PricingView.vue:35, 42` : « -10 % » et « 2 mois offerts » pour 43,09 €
  (2 mois offerts = 39,90 €).
- **Exports PDF/CSV qui échouent sans message** — `SummaryView.vue:322-345` (pas de `catch`).

### P1 — Accessibilité

- **Libellés non reliés** (`<label>` frère sans `for`) — Login, Register, ForgotPassword, ResetPassword,
  Settings (13-14, 36-43, 96-107), Summary (6, 46), PersonModal, ExpenseModal (12 champs), BulkTripModal (8),
  admin (barème : ~37 champs par année sans nom ; fiche utilisateur ; config fiscale), filtres de Trajets (17-32).
  WCAG 1.3.1, 4.1.2, 3.3.2. → un composant `FormField` (label + champ + aide + erreur reliés par `useId`).
- **Autocomplétion d'adresse inutilisable au clavier** — `components/ui/AddressAutocompleteInput.vue` : pas de
  combobox ARIA, sélection uniquement à la souris, la liste se ferme au Tab. → modèle combobox de l'APG.
- **`ConfirmModal` sans sémantique de dialogue** — pas de `role="dialog"`, pas de focus, pas d'Échap.
  → le reconstruire sur `BaseModal`.
- **Messages jamais annoncés** — toasts (`ToastContainer.vue` sans `aria-live`), erreurs des pages de connexion,
  succès des paramètres, erreurs des modales, admin (« Enregistré » affiché 2 s). WCAG 4.1.3.
- **Échap dans un champ ferme toute la modale** — `BaseModal.vue:61` capte l'événement venu des champs
  (nom de favori, autocomplétion) : la saisie est perdue. → `@keydown.escape.stop` sur ces champs.
- **Boutons à icône nommés par leur glyphe** — ★ × ✕ dans ExpenseModal (« étoile noire », « multiplication »),
  « ← » de Trajets. WCAG 4.1.2, 2.4.4.
- **États portés par la couleur seule** — choix du véhicule (ExpenseModal, PersonModal), filtres et facture
  sélectionnée des Justificatifs, étapes. WCAG 4.1.2, 1.4.1.
- **Focus invisible sur les champs fichier et l'interrupteur repas** (`sr-only` dans un label, pas de `:focus-within`).
- **Focus perdu** après confirmer / ignorer / détacher un passage (Justificatifs) ; pas de gestion du focus
  dans la modale d'association.
- **Suppression d'une facture en un clic, sans confirmation ni annulation** — Justificatifs. WCAG 3.3.4.
- **Titre d'onglet identique sur toutes les pages, aucun `h1` dans l'app connectée** — WCAG 2.4.2 (niveau A).

### P1 — Thème et contraste

- **Nuance -600 absente du thème sombre** — `assets/main.css:350-431` : `text-red-600` (toutes les erreurs),
  `emerald-600`, `rose-600`, `blue-600`, `amber-600` restent en hex clair (~3,6:1).
- **Carte du total annuel illisible en sombre** — `.report-total` (`workspace.css:887`) : dégradé de
  `rgb(var(--gray-900))` (presque blanc en sombre) vers `#5b172f`, texte blanc. Confirmé au rendu.
- **Bouton principal invisible en sombre** — `#171416` codé en dur (`main.css:530-538`, `568-578`) pour connexion,
  tarifs, admin, paramètres. Confirmé au rendu sur Tarifs. → un seul style : `.primary-action`.
- **`--border-color` (et `--text-muted`, `--surface-muted`, `--accent`) jamais définis** — 20 usages dans le CSS
  des Justificatifs : bordures absentes. Confirmé au rendu (`border-style: none`).
- **Texte gris trop pâle en thème clair** — `text-gray-400` (~3,1:1) sur Trajets (122 cellules de date),
  Paramètres, Tarifs, Récapitulatif, admin, Justificatifs (~50 éléments). Mesuré au rendu. → `gray-500` minimum.
- **Couleurs de texte 400–600** — `red-400` (2,8:1), `amber-500` (2,2:1), `emerald-600` (3,8:1), `blue-500` sur
  `blue-50` (3,4:1) ; en sombre, « A/R » de Trajets à 3,35:1 et boutons « Changer » des Justificatifs à 3,7:1.
- **Bordures de champs à ~1,4:1** (`gray-200`/`gray-300`) — connexion, admin, modales. WCAG 1.4.11.

### P1 — Responsive

- **Tableau Trajets coupé en mobile** — `TripDetailView.vue:57` : conteneur `overflow-hidden`, colonnes « A/R » et
  « Déduction » hors écran sans défilement possible. Confirmé au rendu (tableau 513 px dans 351 px).
- **Bouton « Enregistrer » du barème admin dans la zone qui défile** — `.rate-editor > div { min-width: 600px }`.
- **Lignes des Justificatifs probablement coupées entre ~1024 et ~1208 px** (à confirmer).

### P2 (regroupés)

- **Texte sous 12 px** : 64 déclarations de 8 à 11 px dans `workspace.css`, 2 dans `main.css` (logo 8 px,
  « PASSAGE n » 8 px, étapes 9 px, avertissements du récap 10 px, menu admin 10 px…). Mesuré sur toutes les pages.
- **Couleurs en dur** : `#ded9da` (cadre de l'app, clair en sombre), `#253e31` (toast), pastilles et bandeaux
  des Justificatifs, ombres bleues héritées.
- **Deux systèmes de couleurs par type de frais** (Tailwind dans le récap, `--tone-*` dans le calendrier) ;
  `SummaryCard` choisit l'icône d'après la couleur (parking → voiture).
- **Nombres au format anglais** (« 2.70 € », « 0.636 €/km ») — utiliser `Intl.NumberFormat('fr-FR')`.
- **Erreurs avalées** : Profils (suppression, favori), Tarifs (abonnement), admin (chargements et enregistrements),
  Trajets (chargement).
- **Mise en page mobile** : Départ/Arrivée en 2 colonnes à 375 px (modales), toasts plus larges que l'écran,
  `max-h-[90vh]` au lieu de `dvh`.
- **Menu mobile** : pas de focus à l'ouverture, Échap seulement dans le tiroir, pas de retour du focus.
- **Tableaux** : pas de `caption`, en-tête vide, `colspan` faux (récap pluriannuel), pagination admin sans repères.
- **Modèle de statut d'abonnement incohérent** (admin) : « Aucun » devient « Inactif » à l'enregistrement.
- **Émojis comme icônes** (modales, profils, toasts, favicon) alors qu'`AppIcon` couvre ces cas.
- **CSS mort ou en double** : bloc `receipt-*` (~330 lignes), `.admin-card`, classes Tailwind écrasées sur les pages
  de connexion.
- **Données** : salaire stocké en `localStorage` pour tous les profils ; import CSV ligne par ligne (doublons après
  un échec partiel) ; liste admin paginée en PHP avec une requête par ligne.

- **Focus invisible sur 10 champs admin** (`focus:outline-none` sans anneau de remplacement) ; double anneau
  (accent + bleu du plugin `@tailwindcss/forms`) sur les autres champs.
- **Réduction des animations trop brutale** — `main.css:341` met toutes les durées à 0,01 ms sans limiter les
  répétitions : les 5 indicateurs de chargement deviennent invisibles pour qui a activé « réduire les animations ».
- **Blanc et cases à cocher inversés en sombre** — `white` pointe vers `--surface` : pastilles d'interrupteur
  sombres sur piste sombre ; cases à cocher du plugin restent blanches.
- **Opacité ignorée sur les teintes de couleur** — `bg-blue-50/40` ne génère aucun CSS (les teintes ne sont pas
  des triplets RGB comme `gray`).
- **Règles redéfinies plus loin** : 46 couples sélecteur/contexte déclarés deux fois (bloc « 2026 direction »,
  deux générations de CSS des Justificatifs) ; pas de jetons de rayon, d'ombre ni d'espacement
  (26 rayons, 29 ombres, 47 espacements différents).

### P3

- `confirm()` natif à 4 endroits alors que `ConfirmModal` existe ; nom du produit « Frais Réels » / « FraisZen » ;
  Google Fonts chargé depuis Google (performance, question RGPD) ; glyphes « ↗ » sur des liens internes.

## Motifs systémiques (à corriger une fois)

1. **Pas de primitives de formulaire** : `FormField`, `IconButton` (nom obligatoire), `FormError` (`role="alert"`),
   combobox d'adresse. Cela règle à lui seul une quinzaine de constats P1.
2. **Palette incomplète** : nuance -600 en sombre, `gray-500` minimum pour le texte, tokens de bordure et de canevas,
   un seul bouton principal.
3. **Échelle typographique** : remonter les 66 tailles de 8–11 px à 12 px minimum (11 px pour les surtitres).
4. **Annonces et focus** : région `aria-live` partagée (toasts), titres de page par route, `h1`.
5. **Logique fiscale dupliquée côté navigateur** : tout montant doit venir de l'API.

## Ce qui fonctionne

- `BaseModal` : dialogue, piège à focus, Échap, retour du focus — à généraliser.
- Thème centralisé (`tailwind.config.js` → variables CSS), appliqué avant le premier rendu, sans flash.
- Focus visible global, `prefers-reduced-motion` respecté, `autocomplete` corrects sur la connexion.
- Aucun défilement horizontal de page à 375, ~500 et 1280 px ; cibles tactiles correctes presque partout.
- `AdminUsersView` protège contre les réponses périmées ; tableau de bord admin avec `role="status"` et « Réessayer ».

## Plan de correction proposé (une branche par lot, depuis `develop`)

| Lot | Contenu | Pages touchées | Taille |
|-----|---------|----------------|--------|
| 0 | `DESIGN.md` (`/impeccable document`) : échelle de texte, couleurs, bouton principal, bordures | — | S |
| A | CSS commun : nuances -600/-950 sombres et teintes en triplets RGB, `--border-color` & co, `.report-total`, bouton principal unique, canevas, `--gray-400` clair assombri (~4,8:1, corrige 60 usages d'un coup), 12 px min, bordures et focus des champs, réduction des animations, CSS mort et règles en double | toutes | L |
| B | Montants fiscaux : barème de Trajets et détail du récap depuis l'API, forfait 10 % (net imposable, plafond par année), prix annuel, exports avec erreur, format fr-FR | Trajets, Récap, Tarifs | M (front + back) |
| C | Formulaires accessibles : `FormField`, combobox d'adresse, `ConfirmModal` sur `BaseModal`, import CSV au clavier, Échap, toasts annoncés, titres de page + `h1` | toutes | L |
| D | Justificatifs : états ARIA, focus après action, confirmation de suppression, largeur 1024–1208 px, courses | Justificatifs | M |
| E | Admin : tableau du barème, erreurs, statuts d'abonnement, pagination, menu | Admin | M |
| F | Trajets : tableau mobile, filtres, lien retour, double chargement | Trajets | S |

Ordre recommandé : 0 → A → B (chiffres faux, impact utilisateur direct) → C → F → D → E.
Le lot B touche aussi le back (l'API doit renvoyer le détail du barème) : à traiter avec `task test`.
