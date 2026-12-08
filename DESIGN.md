---
name: FraisZen
description: Le carnet de bord serein des frais réels, du trajet du lundi à la case 1AK.
colors:
  ink: "#121011"
  ink-soft: "#231f20"
  graphite: "#393335"
  slate-text: "#524b4d"
  muted-text: "#6f676a"
  quiet-line: "#787073"
  hairline: "#ccc6c8"
  divider: "#e2dedf"
  mist: "#f1efef"
  paper: "#f8f7f7"
  surface: "#ffffff"
  raspberry-wash: "#fff1f6"
  raspberry-soft: "#ffdce9"
  raspberry-focus: "#e73b7a"
  raspberry: "#d11e5e"
  raspberry-deep: "#b5144c"
  raspberry-ink: "#941140"
  wine: "#5b172f"
  tone-travel: "#4274cc"
  tone-remote: "#268063"
  tone-toll: "#966524"
  danger: "#b91c1c"
  danger-wash: "#fef2f2"
  success: "#047857"
  success-wash: "#ecfdf5"
  warning: "#b45309"
  warning-wash: "#fffbeb"
typography:
  display:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(2.25rem, 4vw, 3.5rem)"
    fontWeight: 600
    lineHeight: 1.05
    letterSpacing: "-0.04em"
    fontFeature: "tnum"
  headline:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(1.5rem, 2.7vw, 2.25rem)"
    fontWeight: 600
    lineHeight: 1.15
    letterSpacing: "-0.04em"
  title:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 600
    lineHeight: 1.35
    letterSpacing: "-0.01em"
  body:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.5
  body-small:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.8125rem"
    fontWeight: 400
    lineHeight: 1.45
  label:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 500
    lineHeight: 1.35
  overline:
    fontFamily: "Inter, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.6875rem"
    fontWeight: 600
    lineHeight: 1.3
    letterSpacing: "0.12em"
rounded:
  xs: "8px"
  sm: "10px"
  md: "12px"
  lg: "18px"
  xl: "28px"
  pill: "999px"
spacing:
  "1": "4px"
  "2": "8px"
  "3": "12px"
  "4": "16px"
  "5": "20px"
  "6": "24px"
  "8": "32px"
components:
  button-primary:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.surface}"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    padding: "11px 17px"
    height: "42px"
  button-primary-hover:
    backgroundColor: "{colors.raspberry-deep}"
    textColor: "{colors.surface}"
  button-quiet:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    typography: "{typography.label}"
    rounded: "{rounded.sm}"
    padding: "9px 12px"
  button-quiet-hover:
    backgroundColor: "{colors.mist}"
  button-icon:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.graphite}"
    rounded: "{rounded.pill}"
    size: "38px"
  input:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    typography: "{typography.body}"
    rounded: "{rounded.sm}"
    padding: "10px 12px"
    height: "42px"
  card:
    backgroundColor: "{colors.surface}"
    rounded: "{rounded.lg}"
    padding: "20px"
  nav-item:
    textColor: "{colors.slate-text}"
    typography: "{typography.label}"
    rounded: "{rounded.sm}"
    padding: "10px 11px"
  nav-item-selected:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.surface}"
  chip-filter:
    textColor: "{colors.muted-text}"
    typography: "{typography.label}"
    rounded: "{rounded.xs}"
    padding: "7px 9px"
  chip-filter-active:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
  report-total:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.surface}"
    typography: "{typography.display}"
    rounded: "{rounded.lg}"
    padding: "24px"
---

# Design System: FraisZen

## Overview

**Creative North Star: "Le carnet de bord serein"**

FraisZen sert à tenir, jour après jour, le carnet de ses frais réels, puis à en sortir sans stress le montant à
reporter sur la déclaration. Le système visuel est celui d'un carnet bien tenu : du papier tiède, de l'encre presque
noire, des traits fins, et une seule couleur vive, le framboise, posée là où l'œil doit aller. Rien ne crie ; tout est
lisible, aligné, rangé. La sérénité vient de la retenue et de la précision, pas de la décoration.

L'interface est un outil de travail (mode « Operate ») : densité moyenne, beaucoup de chiffres, des listes et des
grilles qu'on parcourt vite. La personnalité tient dans les détails : les coins généreux de la coque, les chiffres en
chasse fixe, les pastilles de type de frais en tons sourds, le bouton principal à l'encre qui rougit au survol.
Le thème sombre n'est pas une inversion brute : c'est le même carnet, lu à la lampe, avec des gris chauds et un
framboise plus clair.

Ce fichier fixe la cible. Le code actuel s'en écarte encore sur plusieurs points relevés par l'audit du
9 décembre 2026 (tailles sous 12 px, gris de texte trop pâle, quatre styles de bouton principal, couleurs en dur
qui ne suivent pas le thème sombre) ; les corrections doivent converger vers les valeurs ci-dessus.

**Key Characteristics:**
- Encre et papier tièdes, une seule couleur d'accent (framboise), utilisée avec parcimonie.
- Chiffres en chasse fixe (`tabular-nums`), format français (`1 234,56 €`).
- Surfaces plates séparées par des traits fins ; ombres très diffuses, jamais dramatiques.
- Coins arrondis réguliers, plus généreux sur les grands conteneurs.
- Deux thèmes à parité : tout ce qui existe en clair existe en sombre.

## Colors

Une palette « encre sur papier » à neutres légèrement rosés, un accent framboise et trois tons sourds par type de
frais. Toutes les couleurs vivent dans des variables CSS en triplets RGB (`--gray-*`, `--accent-*`, `--tone-*`,
`--surface`) redéfinies sous `:root[data-theme="dark"]` ; Tailwind les expose via `gray-*`, `indigo-*` (= accent)
et `white` (= surface).

### Primary
- **Framboise** (`raspberry`, `--accent-500`) : la seule couleur vive. Survol du bouton principal (en version
  profonde), icône de la page active dans le menu, jour courant du calendrier, contour de focus (en version
  `raspberry-focus`, `--accent-400`). En sombre, elle s'éclaircit (`#e94581`) pour garder son contraste.
- **Framboise profond** (`raspberry-deep`, `--accent-600`) : survol du bouton principal, texte d'accent sur fond clair.
- **Lavis framboise** (`raspberry-wash`, `raspberry-soft`) : fonds de sélection discrets (jour sélectionné, avatar).

### Secondary
- **Lie-de-vin** (`wine`, `#5b172f`) : uniquement en fin de dégradé sur les cartes « signature » (carte d'abonnement,
  total annuel). Jamais en aplat, jamais pour du texte.

### Tertiary
- **Tons de type de frais** (`--tone-blue`, `--tone-mint`, `--tone-peach`) : pastilles d'icône trajet, télétravail,
  péage. Toujours accompagnés d'une icône et d'un libellé : la couleur seule ne porte jamais le sens.

### Neutral
- **Encre** (`ink`, `--gray-900`) : texte principal, fond du bouton principal et de l'élément de menu actif.
- **Graphite / ardoise** (`graphite`, `slate-text`, `--gray-700`/`600`) : texte secondaire fort, icônes.
- **Texte discret** (`muted-text`, `--gray-500`) : légendes, aides, métadonnées. C'est le gris le plus clair autorisé
  pour du texte.
- **Trait discret** (`quiet-line`, `--gray-400`) : bordures de champs et contrôles (≥ 3:1). Cible : `#787073` en clair
  (aujourd'hui `#978f92`, trop pâle pour du texte).
- **Trait fin / filet** (`hairline`, `divider`, `--gray-300`/`200`) : séparateurs et contours de cartes, décoratifs.
- **Brume, papier, surface** (`mist`, `paper`, `surface`, `--gray-100`/`50`, `--surface`) : fonds de survol,
  fond de page, cartes.
- **États** (`danger`, `success`, `warning` et leurs lavis) : erreurs, confirmations, alertes. Texte en nuance 700,
  fonds en nuance 50 ; les deux thèmes doivent les définir (la nuance 600 manque aujourd'hui en sombre).

### Named Rules
**La règle de l'encre unique.** Le framboise couvre moins de 10 % d'un écran. S'il apparaît partout, il ne signale
plus rien.

**La règle du gris lisible.** Aucun texte en dessous de `--gray-500` (≥ 4,5:1 sur papier comme sur surface).
`--gray-400` est réservé aux bordures de contrôles et aux icônes décoratives.

**La règle des deux thèmes.** Aucune couleur littérale (hex, `rgb()` en dur, `white`) hors des blocs de variables :
toute couleur passe par une variable qui existe en clair et en sombre.

## Typography

**Display Font:** Inter (avec ui-sans-serif, system-ui)
**Body Font:** Inter
**Label/Mono Font:** Inter en chiffres tabulaires (`font-variant-numeric: tabular-nums`)

**Character:** Une seule famille, travaillée par la graisse et l'interlettrage : titres serrés et légèrement
négatifs, corps neutre, surtitres en capitales espacées. Les montants sont la vraie « display » de l'app.

### Hierarchy
- **Display** (600, clamp 36–56 px, 1,05) : les grands montants (total annuel, déduction estimée). Chiffres tabulaires.
- **Headline** (600, clamp 24–36 px, 1,15, −0,04 em) : titre de page, un seul par écran, en `h1`.
- **Title** (600, 16 px, 1,35) : titres de section et de carte.
- **Body** (400, 14 px, 1,5) : texte courant, champs de formulaire. Lignes de 65–75 caractères maximum.
- **Body small** (400, 13 px) : descriptions sous un titre, contenu dense de tableau.
- **Label** (500, 12 px) : boutons, onglets, filtres, en-têtes de tableau, métadonnées.
- **Overline** (600, 11 px, 0,12 em, capitales via `text-transform`) : petits surtitres de section
  (« MON QUOTIDIEN »). Seule exception autorisée sous 12 px.

### Named Rules
**La règle des 12 pixels.** Aucun texte sous 12 px, y compris sur mobile, à la seule exception des surtitres
en capitales (11 px). On ne réduit jamais une taille dans une media query mobile.

**La règle du montant tabulaire.** Tout montant, distance ou compteur s'affiche en chiffres tabulaires et au format
`fr-FR` (`Intl.NumberFormat`), jamais avec `toFixed()` brut.

**La règle de la casse en CSS.** Les capitales des surtitres et pastilles viennent de `text-transform: uppercase`,
pas du texte source.

## Layout

Coque en deux panneaux sur bureau (≥ 1024 px) : menu latéral de 236 px et zone principale, posés sur un fond de
canevas avec 20 px de marge et 10 px d'écart. Sous 1024 px, le menu devient un tiroir et la zone principale prend
tout l'écran. Les pages ont une marge intérieure de 28 px (26 px latéralement), réduite à 16 px sur mobile.

L'espacement suit une grille de 4 px (4, 8, 12, 16, 20, 24, 32). Les points de rupture sont ceux de Tailwind :
640, 768, 1024, 1280 px ; les media queries CSS utilisent `max-width: 639/767/1023/1279px`. À 375 px, les champs
d'adresse et les paires de champs passent sur une colonne ; les tableaux larges défilent horizontalement dans un
conteneur dédié (`overflow-x: auto`, focusable), jamais coupés.

**La règle du défilement contenu.** Une page ne défile jamais horizontalement ; seul un tableau, dans son propre
conteneur, peut le faire.

## Elevation & Depth

Le système est plat avec des couches tonales : papier (`--gray-50`) pour la page, surface pour les cartes, traits fins
pour séparer. Les ombres existent mais restent ambiantes, à peine perceptibles, et ne servent qu'à décoller une carte
du papier ; elles disparaissent visuellement en sombre, où la séparation repose sur les traits.

### Shadow Vocabulary
- **Ambiante basse** (`box-shadow: 0 8px 20px rgb(23 16 18 / 0.025)`) : cartes de synthèse du haut de page.
- **Ambiante carte** (`box-shadow: 0 12px 32px rgb(23 16 18 / 0.035)`) : panneaux principaux (calendrier, journée).
- **Bouton principal** (`box-shadow: 0 4px 12px rgb(16 12 13 / 0.12)`) : seule ombre « tenue », sous le bouton à l'encre.
- **Modale** : voile `rgb(var(--gray-900) / 0.5)` derrière, carte sans ombre forte.

### Named Rules
**La règle du papier à plat.** Pas plus de trois ombres différentes dans l'app. Une nouvelle surface reprend une
ombre existante ou n'en a pas.

## Shapes

Des coins réguliers, plus généreux à mesure que l'objet grandit : 8 px pour les puces et petits contrôles, 10 px pour
les champs et boutons discrets, 12 px pour le bouton principal, 18 px pour les cartes et panneaux, 28 px pour les
angles extérieurs de la coque (le menu et la zone principale se répondent : grands coins à l'extérieur, 8 px à la
jonction). Cercles pour les avatars, boutons icône et pastilles. Les contours sont des filets de 1 px.

**La règle des six rayons.** Seuls les rayons `xs`, `sm`, `md`, `lg`, `xl` et `pill` existent ; toute autre valeur
est une dérive.

## Components

### Buttons
- **Shape :** coins doux (12 px pour le principal, 10 px pour le discret), cercle pour le bouton icône (38 px).
- **Principal :** fond encre (`--gray-900`), texte surface, 12 px graisse 600, 11×17 px, ombre « bouton principal ».
  En sombre il s'inverse naturellement (encre claire, texte sombre). Un seul style de bouton principal dans toute
  l'app, y compris connexion, tarifs et admin : la classe `.primary-action`.
- **Survol / Focus :** survol en framboise profond ; focus clavier par un contour framboise de 2 px décalé de 3 px.
  Désactivé : opacité 0,4 et curseur interdit, avec une explication visible à proximité.
- **Discret (`.quiet-button`) :** surface, filet `--gray-200`, texte encre, 12 px ; survol en brume.
- **Icône (`.icon-button`) :** cercle de 38 px, filet, icône graphite ; toujours un `aria-label`.
- **Danger :** texte `danger` (nuance 700) sur surface, survol en lavis rouge ; jamais de texte rouge 400–600.

### Chips
- **Style :** filtres de catégorie et pastilles de type : texte `muted-text` 12 px, coins 8 px, sans fond au repos.
- **State :** actif = fond papier, filet `--gray-200`, texte encre, et `aria-pressed="true"` ; la sélection ne se lit
  jamais à la seule couleur.

### Cards / Containers
- **Corner Style :** 18 px (16 px pour les petites cartes de synthèse).
- **Background :** surface sur fond papier.
- **Shadow Strategy :** ombres ambiantes (voir Elevation & Depth).
- **Border :** filet 1 px `--gray-200`.
- **Internal Padding :** 16 à 24 px.

### Inputs / Fields
- **Style :** surface, filet `--gray-400` (≥ 3:1), coins 10 px, hauteur 42 px, texte 14 px encre.
- **Label :** toujours un libellé visible relié au champ (`for`/`id` via `useId`) ; le placeholder n'est qu'un exemple.
- **Focus :** contour framboise 2 px décalé de 3 px (un seul anneau, pas celui du plugin `@tailwindcss/forms`).
- **Error / Disabled :** message en `danger` 700 sous le champ, relié par `aria-describedby`, `aria-invalid="true"` ;
  désactivé en brume avec texte `muted-text`.

### Navigation
- **Menu latéral :** éléments 12 px, texte ardoise, coins 10 px ; survol papier ; page active en fond encre, texte
  surface, icône framboise, `aria-current="page"`. Sous 1024 px, tiroir avec focus déplacé à l'ouverture, Échap au
  niveau du document et retour du focus au bouton menu.
- **Sous-navigation (admin, onglets) :** contrôle segmenté sur fond brume, onglet actif en surface.

### Carte du total annuel (signature)
Le grand montant de l'année dans un dégradé encre → lie-de-vin, texte blanc, chiffres en Display. En sombre, le
départ du dégradé reste sombre (il ne suit pas `--gray-900`, qui devient clair) : le texte blanc doit garder
≥ 4,5:1 sur toute la surface.

### Grille du calendrier (signature)
Grille ARIA à focus itinérant : un seul jour tabulable, flèches pour se déplacer, chaque frais affiché avec icône de
type + libellé + montant. Weekends et jours hors du mois en tons plus discrets, jour courant cerclé de framboise.

## Do's and Don'ts

### Do:
- **Do** utiliser `.primary-action` (encre, survol framboise profond) pour toute action principale, une seule par zone.
- **Do** passer chaque couleur par une variable qui existe dans les deux thèmes, y compris les nuances 600 des états.
- **Do** relier chaque champ à un libellé visible, chaque erreur à son champ, et annoncer les confirmations via une
  région `aria-live` (toasts compris).
- **Do** afficher les montants en chiffres tabulaires et au format `fr-FR` ; les montants fiscaux viennent de l'API,
  jamais d'un barème recopié côté navigateur.
- **Do** accompagner chaque couleur de type de frais d'une icône `AppIcon` et d'un libellé.
- **Do** donner aux cibles tactiles au moins 24×24 px (44 px visés sur mobile pour les actions fréquentes).

### Don't:
- **Don't** écrire de texte sous 12 px (sauf surtitre en capitales à 11 px), ni réduire une taille en media query mobile.
- **Don't** utiliser `--gray-400` ou plus clair pour du texte, ni des nuances 400–600 de rouge, vert, ambre ou bleu
  pour du texte sur fond clair.
- **Don't** coder une couleur en dur (`#171416`, `#ded9da`, `white`…) ni recolorer une classe Tailwind par un
  sélecteur de page (`.admin-workspace .bg-indigo-600`).
- **Don't** utiliser d'émoji comme icône d'interface ; `AppIcon` (masqué aux lecteurs d'écran) les remplace.
- **Don't** utiliser `confirm()` natif : `ConfirmModal`, bâti sur `BaseModal`, pour toute action destructive.
- **Don't** couper un tableau avec `overflow: hidden` ; il défile dans son conteneur.
