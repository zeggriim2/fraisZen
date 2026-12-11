# Conventions et ajout d’une fonctionnalité

## Conventions pour agents IA

Pour toute contribution automatisée :

1. partir de `origin/develop` ;
2. ne jamais modifier directement `develop` ou `main` ;
3. créer une branche par issue contenant le numéro d’issue ;
4. ouvrir une PR vers `develop` ;
5. lier explicitement la PR avec `Issue: #XX` et `Closes #XX` ;
6. exécuter les vérifications via Docker/Taskfile ;
7. ne pas installer PHP, Composer ou Node directement sur l’hôte ;
8. ne jamais merger automatiquement ;
9. documenter dans la PR les commandes réellement exécutées et leurs résultats ;
10. signaler clairement tout blocage Docker, CI ou manque de spécification.

## Ajout d’une fonctionnalité

Flux recommandé :

1. lire l’issue et vérifier les labels ;
2. créer une branche depuis `origin/develop` ;
3. écrire ou adapter un test avant le code applicatif ;
4. implémenter dans le contexte borné concerné ;
5. garder les contrôleurs minces ;
6. mettre à jour les types et clients frontend si l’API change ;
7. lancer `task test` puis `task analyse` ;
8. ouvrir une PR draft vers `develop`.

Pour une tâche purement documentation, aucun test applicatif nouveau n’est requis, mais les commandes projet demandées par l’issue doivent être exécutées et reportées.
