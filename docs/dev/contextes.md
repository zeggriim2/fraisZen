# Contextes bornés et calculs

## Contextes bornés

### Auth

Responsabilités :

- inscription ;
- connexion JWT ;
- profil utilisateur courant ;
- modification du profil et du mot de passe ;
- suppression de compte ;
- demande et exécution de reset password ;
- statut d’abonnement et identifiant client Stripe sur l’utilisateur.

Éléments principaux :

- `User` ;
- `ResetPasswordRequest` ;
- `UserRepositoryInterface` ;
- `DoctrineUserRepository` ;
- `AuthController`.

### Person

Responsabilités :

- gestion des personnes rattachées au compte ;
- gestion des trajets favoris par personne.

Éléments principaux :

- `Person` ;
- `FavoriteRoute` ;
- `PersonRepositoryInterface` ;
- `FavoriteRouteRepositoryInterface` ;
- contrôleurs `Person/*` et `FavoriteRoute/*`.

### Expense

Responsabilités :

- création, modification, suppression et liste des dépenses ;
- calculs de résumé annuel ;
- calcul des distances ;
- calcul des indemnités kilométriques ;
- export PDF/CSV ;
- justificatifs de parking.

Hiérarchie Doctrine des dépenses :

```text
Expense
  TravelExpense
  RemoteWorkExpense
  TollExpense
  MealExpense
  ParkingExpense
```

Le type de dépense est modélisé par `ExpenseType` : `travel`, `remote_work`, `toll`, `meal`, `parking`.

### Billing

Responsabilités :

- création de checkout Stripe (`StartCheckoutCommandHandler`), refusée si le compte est déjà `active` ou `past_due` ;
- accès au portail client Stripe ;
- traitement des webhooks (`checkout.session.completed`, `invoice.payment_failed`, `customer.subscription.updated`, `customer.subscription.deleted`) ;
- mise à jour du statut d’abonnement ;
- résiliation des abonnements Stripe à la suppression d’un compte (`SubscriptionCancellerInterface`, appelée par les deux `DeleteUserCommandHandler`, Auth et Admin, avant la suppression : si Stripe échoue, le compte est conservé) ;
- protection des routes API par abonnement.

`SubscriptionMiddleware` bloque les routes `/api/*` si l’utilisateur connecté n’a pas un abonnement `active`, sauf pour :

- `/api/auth/` ;
- `/api/billing/` ;
- `/api/admin/`.

### Admin

Responsabilités :

- statistiques d’administration ;
- liste, détail et export CSV des utilisateurs ;
- mise à jour du statut d’abonnement utilisateur (`active`, `canceled` ou `inactive` ; `past_due` n’est posé que par le webhook Stripe) ;
- configuration fiscale annuelle ;
- gestion des barèmes kilométriques.

### SharedKernel

Responsabilités :

- interfaces communes de bus ;
- implémentations Messenger des bus ;
- exceptions partagées ;
- value object UUID ;
- services transverses comme les jours fériés.

## Entités et calculs principaux

### Dépenses

Les dépenses utilisent une hiérarchie d’entités Doctrine. Les sous-types ajoutent leurs champs spécifiques :

- `TravelExpense` : distance, puissance fiscale, type de véhicule, électrique, départ, arrivée, aller-retour ;
- `RemoteWorkExpense` : jour de télétravail ;
- `TollExpense` : montant de péage, départ, arrivée ;
- `MealExpense` : montant repas, valeur repas à domicile, contribution employeur, sans justificatif ;
- `ParkingExpense` : montant, localisation, nom de justificatif.

### Résumé annuel

`GetExpensesSummaryQueryHandler` :

- récupère les dépenses d’une personne sur une année ;
- agrège les trajets par données utiles au barème ;
- compte les jours de télétravail ;
- additionne péages, repas et parkings ;
- applique la configuration fiscale annuelle si elle existe ;
- calcule le total annuel.

La réponse de `GET /api/expenses/summary` contient aussi, depuis la v1.5.0 :

- `travel.breakdown` : le détail par véhicule (type, puissance déclarée et puissance du barème, tranche, taux, partie fixe, majoration électrique, kilomètres, déduction). Le total des trajets est la somme de ces lignes arrondies au centime ;
- `travel.trips[].deduction` : la part de chaque trajet dans la déduction de son véhicule, au prorata des kilomètres. La page Trajets et le récapitulatif l’affichent telle quelle, sans recalcul côté front ;
- `standardDeduction` : le taux, le minimum, le maximum et l’année de référence de l’abattement de 10 %, fournis par `StandardDeductionProvider` (bornes 2021 à 2025, dernière année connue réutilisée au-delà). Le front compare le total à ce forfait à partir du salaire saisi par l’utilisateur.

### Barème kilométrique

`KilometricAllowanceCalculator` regroupe les trajets par type de véhicule, puissance fiscale et caractère électrique, puis applique les tranches du barème.

`BaremeKilometriqueProvider` contient un barème de référence 2023, réutilisé pour 2024 et 2025 lorsque l’année ne définit pas ses propres taux. Le modèle `BaremeKilometrique` et les écrans admin permettent de gérer des barèmes persistés.

### Exports

Les exports passent par :

- `SummaryExporterInterface` ;
- `SummaryExporterRegistry` ;
- `DompdfSummaryPdfExporter` ;
- `CsvSummaryExporter`.

Les exporteurs sont tagués avec `app.summary_exporter`.

