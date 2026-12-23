# Recette manuelle — Authentification

Préconditions : base PostgreSQL de test migrée et utilisateur actif provisionné par un opérateur autorisé.

## Scénarios
1. POST /api/auth/login avec email et mot de passe corrects : 200, jeton Bearer et profil sans passwordHash.
2. Mot de passe incorrect : 401 avec message générique.
3. Adresse inconnue : 401 avec le même message générique.
4. Compte inactif : 401.
5. GET /api/auth/me sans jeton : 401.
6. GET /api/auth/me avec jeton valide : 200 et profil courant.
7. GET /api/users avec rôle RECEIVER ou SELLER : 403.
8. POST /api/users par SUPER_ADMIN avec mot de passe de moins de 12 caractères : 400.
9. Création d'un SELLER sans receiverId ou avec receveur non valide : 400.
10. Création d'un compte avec email déjà utilisé : 409.

Ces scénarios décrivent la recette attendue ; ils ne remplacent pas encore des tests automatisés exécutés en CI.