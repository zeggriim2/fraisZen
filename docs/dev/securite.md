# Sécurité

## Sécurité

### Authentification

L’API utilise JWT sur le firewall `/api`. Les routes publiques explicites sont :

- login ;
- register ;
- forgot password ;
- reset password ;
- webhook billing.

Toutes les autres routes `/api` exigent un utilisateur authentifié, sauf règles plus spécifiques comme l’administration.

### Administration

`/api/admin` exige `ROLE_ADMIN` via `security.yaml`.

### Ownership multi-utilisateur

Les données métier sont rattachées à un utilisateur ou à une personne. Les handlers et repositories doivent préserver l’isolation entre comptes. Toute évolution touchant les dépenses, personnes, exports ou justificatifs doit vérifier que l’utilisateur courant ne peut pas lire ou modifier les données d’un autre compte.

### Abonnement

Le middleware d’abonnement renvoie HTTP 402 quand l’accès API est bloqué pour un utilisateur non actif. Le frontend intercepte ce statut et redirige vers `/pricing`.

### Justificatifs et données sensibles

Les justificatifs peuvent contenir des données personnelles ou fiscales. Points de vigilance :

- ne jamais exposer les fichiers entre utilisateurs ;
- contrôler taille et type des uploads ;
- ne pas commiter de fichiers réels ;
- stocker les fichiers via le répertoire configuré, pas dans le code source.

### Secrets

Ne jamais commiter :

- clés JWT privées ;
- clés Stripe ;
- secrets webhook ;
- mots de passe de base de données réels ;
- tokens GitHub ou clés d’API externes.

Les valeurs dans les exemples CI sont des valeurs de test destinées aux workflows.

