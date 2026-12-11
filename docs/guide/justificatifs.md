---
title: "Justificatifs"
description: "Importez une facture de télépéage, vérifiez les passages détectés, rapprochez-les de vos péages et joignez un ticket ou une facture à un frais."
---

# Justificatifs

FraisZen garde vos justificatifs à côté des frais qu'ils prouvent, de deux façons :

- l'écran **Justificatifs** range vos factures de télépéage et relie chacun de leurs passages au péage correspondant dans vos frais ;
- la fiche d'un péage, d'un parking ou d'un repas sur facture accepte un ticket ou une facture.

## Importer une facture de télépéage

1. Sélectionnez la personne concernée sous **Profil fiscal** : les justificatifs sont rangés par personne.
2. Dans le menu, ouvrez **Justificatifs**.
3. Cliquez sur **Ajouter un justificatif** et choisissez la facture au format PDF.

FraisZen analyse la facture : fournisseur, numéro, période, montant total et liste des passages. Il cherche ensuite, pour chaque passage, le péage correspondant dans vos frais.

![L'écran Justificatifs : une facture de péage de démonstration analysée, 3 passages détectés dont 2 à traiter](/captures/justificatifs-desktop.png)

::: info Factures reconnues
L'analyse automatique reconnaît aujourd'hui les factures de télépéage Fulli au format PDF. Une autre facture est conservée dans la liste avec la mention **À vérifier** et un message d'explication, mais sans passages détectés.
:::

Bon à savoir :

- Seuls les fichiers PDF sont acceptés, jusqu'à 20 Mo.
- Une facture déjà importée est refusée : vous ne pouvez pas l'ajouter deux fois.
- Le sélecteur **Année** affiche les factures importées pendant l'année choisie.
- **Voir le PDF** ouvre la facture d'origine.

## Vérifier et rapprocher les passages

Cliquez sur une facture dans la liste **Mes justificatifs** pour afficher ses passages. Chaque passage a un état :

| État | Ce que cela veut dire | Ce que vous pouvez faire |
| --- | --- | --- |
| **Rattaché** | Le passage est relié à un péage de vos frais. | **Changer** de péage, ou **Détacher** le passage. |
| **Suggestion** | FraisZen a trouvé un péage probable, d'après la date, le montant et le trajet. | **Confirmer** la suggestion, l'**Ignorer**, ou **Changer** de péage. |
| **À associer** | Aucun péage ne correspond. | **Associer à une dépense**. |

![Le détail de la facture : passage 1 rattaché, passage 2 en suggestion, passage 3 à associer](/captures/justificatif-detail-desktop.png)

Les filtres **Tous**, **À traiter** et **Associés** trient les passages. La barre de progression indique combien de passages sont déjà associés.

### Associer un passage ou créer le péage

1. Cliquez sur **Associer à une dépense** (ou **Changer**).
2. FraisZen liste les péages proches de la date et du montant du passage, avec un pourcentage de ressemblance. Cherchez au besoin par date, trajet ou montant.
3. Cliquez sur **Choisir** devant le bon péage.

Le péage n'est pas encore dans vos frais ? Cliquez sur **Créer et associer** : FraisZen crée un péage prérempli avec la date, le trajet et le montant du passage, et l'associe à ce passage.

### Supprimer une facture

Le bouton **×** en haut du détail supprime la facture, ses passages et leurs rapprochements. FraisZen vous demande de confirmer. Les frais eux-mêmes sont conservés.

## Joindre un justificatif à un frais

Pour un péage, un parking ou un repas sur facture :

1. Ouvrez le frais depuis le calendrier.
2. Dans sa fiche, cliquez sur **Attacher un justificatif** et choisissez le fichier : PDF, JPG, PNG ou WEBP, jusqu'à 10 Mo.

Cliquez ensuite sur le nom du fichier pour l'ouvrir, ou sur **Supprimer** pour le retirer. Pour un parking, vous pouvez aussi joindre le PDF dès la saisie du frais.

Un repas déclaré **Sans justificatif** est déduit au forfait : sa fiche ne propose pas de justificatif. Les trajets et le télétravail n'en ont pas besoin non plus.

::: tip
Un justificatif reste dans FraisZen, mais conservez aussi vos originaux : l'administration fiscale peut vous les demander.
:::
