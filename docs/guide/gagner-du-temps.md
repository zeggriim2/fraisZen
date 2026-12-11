---
title: "Gagner du temps"
description: "Recopiez une journée type sur d'autres jours, créez tous les trajets d'une période en une fois et importez les péages et repas d'un relevé bancaire CSV."
---

# Gagner du temps

Vos journées de travail se ressemblent ? Saisissez-les une fois, puis laissez FraisZen les reproduire.

## Copier une journée sur d'autres jours

Une journée type (un trajet, un péage, un repas…) se recopie sur d'autres jours en les « peignant » dans le calendrier.

1. Dans le **Calendrier**, cliquez sur un jour qui a déjà des frais.
2. Dans le panneau **Votre journée**, cliquez sur **Copier cette journée**. Sur ordinateur, vous pouvez aussi glisser depuis la poignée ⠿ qui apparaît dans la case du jour. Un bandeau rappelle la journée copiée et ses types de frais.
3. Cliquez sur chaque jour à remplir, ou glissez sur plusieurs jours d'affilée. Cliquez de nouveau sur un jour pour le retirer. Vous pouvez changer de mois sans perdre votre sélection.
4. Vérifiez la barre en bas du calendrier : nombre de jours choisis, nombre de frais qui seront créés et nombre de frais déjà saisis.
5. Cliquez sur **Appliquer**.

![Le mode copie : la journée du 12 mars est copiée sur les 17, 18 et 19 mars ; la barre du bas indique « 3 jours · 1 frais · 5 déjà saisis »](/captures/copie-journee-desktop.png)

Bon à savoir :

- En glissant, les samedis, dimanches et jours fériés sont ignorés. Un clic sur l'un de ces jours l'ajoute quand même.
- Un ⚠ signale un jour qui a déjà des frais. Un frais du même type déjà présent ce jour-là n'est pas recopié ; les autres frais de la journée le sont. Un jour de télétravail ne reçoit pas de trajet, et un jour avec un trajet ne reçoit pas de télétravail : ce jour-là est alors sauté en entier. Sur ordinateur, survolez le ⚠ pour lire la raison.
- Tous les frais de la journée sont copiés, quel que soit le filtre affiché. Les justificatifs et les rapprochements de factures ne sont jamais copiés.
- Pour le télétravail et les repas, les valeurs de référence utilisées sont celles de l'année du jour de destination.
- **Quitter**, **Annuler** ou la touche Échap ferment le mode copie sans rien créer.

### Annuler une copie

Juste après **Appliquer**, un message indique le nombre de frais créés et propose **Annuler** pendant une dizaine de secondes.

Plus tard, ouvrez l'un des frais copiés : sa fiche indique « Fait partie d'une copie de journée » et propose **Supprimer toute la série**. Les frais de la série qui ont un justificatif ou un rapprochement de facture sont conservés.

## Créer les trajets d'une période en une fois

Les **Trajets récurrents** créent le même trajet pour tous les jours travaillés d'une période.

1. Dans le **Calendrier**, cliquez sur **Trajets récurrents**, dans l'encadré « Gagnez du temps ».
2. **Votre rythme** : choisissez la période (par défaut, le mois affiché) et les jours travaillés. Les jours fériés sont retirés automatiquement. Cliquez sur **Continuer**.
3. **Votre trajet** : choisissez un trajet favori ou saisissez le départ et l'arrivée, puis indiquez la distance, le véhicule, la puissance fiscale et l'aller-retour. Un trajet favori ne remplit pas la distance : saisissez-la. Cliquez sur **Continuer**.
4. **Vérification** : contrôlez le nombre de trajets, le total de kilomètres et la liste des dates, puis cliquez sur **Générer**.

![La fenêtre « Trajets récurrents », étape « Votre rythme » : période du 1er au 31 mars 2025, du lundi au vendredi](/captures/ajout-groupe-desktop.png)

::: warning Attention aux doublons
Les trajets récurrents ne tiennent pas compte des frais déjà saisis : sur une période qui contient déjà des trajets, vous les auriez en double. Les jours de congé et de télétravail ne sont pas retirés non plus : supprimez ensuite ces trajets dans le calendrier, ou choisissez des périodes plus courtes.
:::

## Importer un relevé bancaire CSV

FraisZen repère les péages et les repas dans le relevé de compte exporté depuis votre banque.

1. Dans le **Calendrier**, cliquez sur **Importer un relevé CSV**.
2. Déposez le fichier dans la fenêtre, ou cliquez pour le choisir. Les colonnes de date, de libellé et de montant sont reconnues automatiquement.
3. FraisZen n'affiche que les dépenses dont le libellé ressemble à un péage ou à un repas. Décochez celles qui ne sont pas professionnelles, et changez le type (**Péage** ou **Repas**) si besoin.
4. Cliquez sur **Importer**.

![La fenêtre d'import d'un relevé : quatre dépenses détectées, un péage et trois repas, toutes cochées](/captures/import-csv-desktop.png)

Bon à savoir :

- Le fichier est lu dans votre navigateur : seules les lignes cochées sont enregistrées dans FraisZen, pour la personne sélectionnée.
- Seules les dépenses sont lues : les lignes au crédit sont ignorées.
- Un repas importé est enregistré avec le montant du relevé. Si vous l'avez payé en partie avec un titre-restaurant, ouvrez-le ensuite pour indiquer la part employeur.
- Importer deux fois le même relevé crée les frais en double.

## Reprendre un frais existant

Dans la fiche d'un frais, **Dupliquer** ouvre un nouveau frais prérempli avec les mêmes détails, à la même date : pratique pour un second péage ou un second parking dans la journée. Pour reproduire un frais sur d'autres jours, utilisez la [copie de journée](#copier-une-journee-sur-d-autres-jours).
