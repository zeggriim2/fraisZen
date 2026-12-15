# Documentation fonctionnelle FraisZen

FraisZen est une application web destinée aux salariés français qui veulent préparer une déclaration de frais professionnels au régime des frais réels. Elle centralise les personnes du foyer fiscal, les dépenses professionnelles et les exports nécessaires pour contrôler les montants à reporter dans la déclaration de revenus.

> Cette documentation décrit ce qui est présent dans le code et les documents du projet. Les éléments uniquement prévus sont indiqués comme **roadmap**.

## Proposition de valeur

FraisZen aide à :

- saisir les frais professionnels récurrents ou ponctuels ;
- calculer automatiquement les indemnités kilométriques selon le barème kilométrique connu par l’application ;
- suivre les frais de télétravail, péages, repas et parking ;
- produire un récapitulatif annuel par personne ;
- exporter ce récapitulatif en PDF ou CSV pour faciliter la déclaration et l’archivage.

L’objectif produit est de réduire les calculs manuels, les risques d’oubli et la dispersion des justificatifs.

## Profils utilisateurs ciblés

### Utilisateur salarié

Le profil principal est un salarié qui déclare des frais professionnels réels au lieu de l’abattement forfaitaire de 10 %. Il peut suivre ses trajets domicile-travail, ses jours de télétravail et ses dépenses associées à l’activité professionnelle.

### Foyer fiscal

Un même compte peut gérer plusieurs personnes via le module `Person`. Cela permet de séparer les dépenses par membre du foyer fiscal et d’obtenir un récapitulatif annuel par personne.

### Administrateur

Une interface d’administration existe pour gérer les utilisateurs, exporter la liste des utilisateurs, suivre des statistiques et administrer des paramètres fiscaux comme les barèmes kilométriques et les valeurs de référence utilisées dans les calculs.

## Parcours utilisateur principal

1. L’utilisateur crée un compte ou se connecte.
2. Il ajoute une ou plusieurs personnes du foyer fiscal.
3. Il saisit ses dépenses au fil de l’année depuis le calendrier ou les écrans dédiés.
4. Il peut créer des trajets favoris pour réutiliser rapidement des trajets réguliers.
5. Il consulte le récapitulatif annuel par personne.
6. Il exporte les données au format PDF ou CSV.
7. Il utilise les montants calculés pour préparer sa déclaration de revenus.

## Gestion du foyer fiscal et des personnes

Le module personnes permet de créer, modifier, supprimer et lister les membres suivis dans le compte. Chaque personne contient notamment un prénom, un nom, un email optionnel, et peut être marquée comme favorite côté interface.

Les dépenses sont rattachées à une personne. Le résumé annuel, les exports PDF/CSV et les filtres de dépenses utilisent ce rattachement pour éviter de mélanger les montants entre membres du foyer.

## Types de frais gérés

### Trajets

Les trajets représentent les déplacements professionnels ou domicile-travail. Les données gérées incluent :

- date ;
- distance en kilomètres ;
- puissance fiscale éventuelle ;
- type de véhicule : voiture, moto ou cyclomoteur ;
- véhicule électrique pour les voitures ;
- départ et arrivée optionnels ;
- aller-retour ;
- description optionnelle.

L’application prend en compte la distance effective, notamment l’aller-retour quand il est renseigné.

### Télétravail

Les frais de télétravail sont comptés par jour saisi. Le récapitulatif annuel applique une indemnité journalière issue de la configuration fiscale de l’année quand elle existe, avec une valeur de repli présente dans le code.

### Péages

Les péages sont saisis avec un montant, une date, un départ/arrivée optionnels et une description optionnelle. Ils sont additionnés dans le récapitulatif annuel.

### Repas

Les repas professionnels sont saisis avec un montant de repas, une éventuelle contribution employeur et une option `sans justificatif`. Le récapitulatif additionne le montant déductible calculé par l’entité métier.

- Repas sur facture (`withoutReceipt = false`) : montant déductible = montant du repas − valeur du repas à domicile de l’année − part employeur (minimum 0). Il accepte un justificatif et figure dans la boîte à justificatifs.
- Repas sans justificatif (`withoutReceipt = true`) : déduction forfaitaire égale à la valeur du repas à domicile de l’année. Pas de justificatif.

### Parking

Les frais de parking sont gérés avec un montant, une localisation optionnelle et une description. Le code prévoit aussi la gestion d’un nom de justificatif.

### Justificatifs

Un justificatif se joint à un péage, à un parking ou à un repas sur facture (`ReceiptEligibility`, reprise côté interface par `acceptsReceipt`) : upload, téléchargement et suppression via l’API `/api/expenses/{id}/receipt`. Les autres frais (trajet, télétravail, repas sans justificatif) sont refusés (422). Les fichiers sont stockés dans le répertoire de partage applicatif configuré par `APP_SHARE_DIR` et par le volume Docker `receipts_data`.

### Import CSV

L’interface contient un composant d’import CSV pour faciliter la création de dépenses à partir d’un relevé bancaire. La roadmap du projet indique l’objectif de détecter automatiquement les péages et repas depuis un export bancaire.

## Copier une journée

Une journée type (trajet, péage, repas…) se saisit une fois, puis se recopie sur d’autres jours directement dans le calendrier, en mode pinceau.

### Démarrer la copie

- Cliquer sur « Copier cette journée » dans le panneau « Votre journée », ou glisser depuis la poignée d’une case qui a déjà des frais (sur ordinateur).
- La journée source est alors marquée, et tous ses frais sont copiés, quel que soit le filtre de catégorie affiché.

### Choisir les jours

- Cliquer sur un jour l’ajoute ou le retire de la sélection ; glisser sur plusieurs jours ajoute la plage.
- Lors d’un glissé, les samedis, dimanches et jours fériés sont ignorés. Un clic sur un de ces jours l’ajoute quand même.
- La sélection reste active quand on change de mois.
- La barre du bas indique le nombre de jours, le nombre de frais qui seront créés et le nombre de frais déjà saisis. Elle propose « Appliquer ».
- « Quitter » ou la touche Échap sort du mode pinceau sans rien créer.

Les jours qui recevraient un frais déjà présent sont signalés à l’avance par un ⚠ :

- un frais du même type déjà présent le jour cible : ce frais n’est pas copié, les autres frais de la journée le sont ;
- un jour en télétravail ne reçoit aucun trajet, et un jour avec trajet ne reçoit aucun télétravail : le jour est alors sauté en entier.

Le serveur applique ces mêmes règles au moment de la copie et renvoie la liste des frais sautés, avec la raison.

### Ce qui est copié

- Le type, la description et tous les champs propres au type (par exemple le départ, l’arrivée, la distance et le véhicule pour un trajet ; le montant et la contribution employeur pour un repas).
- Pour le télétravail et les repas, les montants sont ceux de l’année du jour cible, et non ceux de la journée source.
- Les justificatifs, les données extraites par OCR et les rapprochements de la boîte à justificatifs ne sont jamais copiés.

La copie est atomique : soit tous les frais sont créés, soit aucun.

### Annuler une copie

Après « Appliquer », un message indique le nombre de frais créés et propose « Annuler » pendant environ 10 secondes.

Chaque copie forme une série. Un frais créé par une copie affiche la mention « Fait partie d’une copie de journée » dans sa fiche, avec un bouton « Supprimer toute la série ». Cette action supprime toutes les copies de la série, sauf celles qui ont un justificatif ou qui sont rattachées à un justificatif de la boîte (rapprochement) : elles sont conservées, pour ne jamais perdre un justificatif téléversé ou un rapprochement.

## Calcul des indemnités kilométriques

Le calcul kilométrique est centralisé dans `KilometricAllowanceCalculator` et `BaremeKilometriqueProvider`.

Fonctionnement métier :

- les trajets sont regroupés par type de véhicule, puissance fiscale et caractère électrique ;
- le total annuel de kilomètres est calculé par groupe ;
- le barème applique des tranches kilométriques ;
- les voitures sont bornées entre 3 et 7 CV ;
- les motos sont regroupées par puissance ;
- les cyclomoteurs utilisent un barème dédié ;
- les voitures 100 % électriques ont une majoration de 20 %.

Le fournisseur de barème contient des valeurs pour 2023, avec réutilisation pour 2024 et 2025 quand aucun barème spécifique n’est défini. Une entité d’administration permet aussi de stocker des barèmes par année.

## Comparaison frais réels vs abattement de 10 %

Le récapitulatif compare le total des frais réels à l’abattement forfaitaire de 10 % (depuis la v1.5.0) :

- l’utilisateur saisit son salaire net imposable annuel (case « salaires » de la déclaration). Il est mémorisé dans le navigateur, séparément pour chaque personne du foyer ;
- le forfait vaut 10 % de ce salaire, borné par le minimum et le maximum de l’année de revenus (de 448 € / 12 829 € pour 2021 à 509 € / 14 555 € pour 2025). Le minimum ne dépasse jamais le salaire lui-même ;
- l’application indique l’option la plus avantageuse et l’écart en euros entre les deux déductions, ou leur égalité ;
- pour une année dont les bornes ne sont pas encore publiées, elle reprend celles de la dernière année connue et le précise à l’écran.

L’écart affiché porte sur le montant déduit du revenu, pas sur l’impôt économisé : le gain d’impôt réel dépend du taux marginal du foyer et n’est pas calculé.

## Exports PDF et CSV

FraisZen propose deux exports de résumé annuel :

- PDF : document formaté généré avec dompdf ;
- CSV : fichier compatible tableur avec les montants récapitulatifs et les détails utiles.

Les exports sont produits depuis le résumé annuel d’une personne pour une année donnée. Le PDF ajoute le nom de la personne quand elle est retrouvée.

## Aide à la déclaration 2042

Le `README.md` et `FEATURES.md` indiquent une aide au remplissage de la déclaration 2042, avec les cases 1AK ou 1BK selon le déclarant. Cette aide est considérée comme existante au niveau produit documenté par le dépôt. Les montants restent à vérifier par l’utilisateur avant déclaration officielle.

FraisZen n’est pas un conseil fiscal personnalisé : l’application aide à préparer et organiser les informations, mais l’utilisateur reste responsable de sa déclaration.

## Abonnement et accès

Le projet contient une intégration Stripe :

- création de session de paiement ;
- portail client ;
- webhooks Stripe ;
- statut d’abonnement sur l’utilisateur ;
- middleware de protection d’accès.

Le `SubscriptionMiddleware` bloque les routes `/api/*` quand le statut d’abonnement de l’utilisateur n’est pas `active`, à l’exception des routes d’authentification, de billing et d’administration. Le frontend redirige vers `/pricing` lorsqu’une réponse HTTP 402 est reçue.

Un compte a au plus un abonnement en cours. Une nouvelle souscription est refusée (HTTP 409, message affiché sur la page des offres) si le compte est `active`, ou `past_due` : dans ce cas, l’abonné régularise dans le portail Stripe.

L’abonnement devient `active` quand le webhook `checkout.session.completed` est traité, parfois quelques secondes après le paiement. Stripe renvoie donc vers `/checkout/success`, qui relit le compte toutes les 2 secondes, pendant 60 secondes au plus. Passé ce délai, la page demande de ne pas s’abonner une seconde fois et propose de vérifier de nouveau. Entre le paiement et le webhook, le serveur ne connaît pas encore l’abonnement : il ne peut pas refuser une seconde souscription.

La roadmap prévoit encore des améliorations SaaS, notamment un plan gratuit limité et une période d’essai avec relance.

## Administration

Les écrans d’administration présents côté frontend couvrent :

- tableau de bord ;
- gestion des utilisateurs ;
- détail utilisateur ;
- configuration fiscale ;
- barème kilométrique.

Côté API, les routes d’administration sont protégées par `ROLE_ADMIN`.

Statuts d’abonnement affichés dans l’administration :

| Statut | Libellé | Signification |
|---|---|---|
| `active` | Actif | Abonnement en cours (paiement Stripe ou administrateur) : seul statut qui donne accès à l’API |
| `past_due` | En retard | Échec de paiement signalé par Stripe ; repasse en `active` quand Stripe signale le paiement régularisé (`customer.subscription.updated`). L’abonné garde l’accès au portail Stripe (Paramètres et page des offres) pour changer de carte |
| `canceled` | Annulé | Abonnement résilié côté Stripe, ou par un administrateur |
| `inactive` | Inactif | Accès coupé par un administrateur |
| _(aucun)_ | Aucun abonnement | Le compte n’a jamais souscrit |

« Aucun abonnement » et « Inactif » sont deux états distincts : la liste des utilisateurs a un filtre pour chacun. Depuis la fiche d’un utilisateur, l’administrateur peut poser `active`, `canceled` ou `inactive` ; `past_due` n’est posé que par Stripe. Tant qu’aucun statut n’est choisi, rien n’est enregistré.

## Limites connues et roadmap

Fonctionnalités indiquées comme **roadmap** ou à compléter :

- comparaison automatique complète frais réels vs abattement 10 % ;
- barèmes multi-années au-delà de la structure actuelle et de l’administration existante ;
- simulateur “et si” ;
- calcul du vrai salaire net ;
- mode multi-employeur ;
- foyer fiscal partagé entre deux déclarants avec usage collaboratif ;
- rappels mensuels par email ;
- plan gratuit limité ;
- période d’essai avec relance.

## Points de vigilance utilisateur

- Les barèmes et valeurs fiscales doivent être contrôlés avant usage déclaratif réel.
- Les justificatifs doivent être conservés selon les exigences fiscales applicables.
- Les exports facilitent la préparation du dossier mais ne remplacent pas une validation fiscale ou comptable.
