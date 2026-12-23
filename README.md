# ZONE-TICKET

Application de gestion de la distribution de tickets WiFi physiques préexistants.

> **Règle fondamentale :** ZONE-TICKET ne génère, ne crée et ne modifie aucun ticket WiFi. Les tickets sont produits dans MikroTik ou dans le système WiFi existant. L'application suit uniquement leur circulation, les ventes, les versements et les commissions.

## Stack cible

- **Runtime :** Node.js 22+
- **API :** Express 5 + TypeScript
- **Base de données :** PostgreSQL (Neon)
- **ORM :** Prisma
- **Validation :** Zod
- **Authentification prévue :** JWT + bcrypt
- **Interface prévue :** React + TypeScript

## Structure

```text
backend/
  prisma/schema.prisma
  src/
    config/
    app.ts
    server.ts
frontend/                 # interface à construire
docs/                     # règles métier et architecture
```

## Circuit opérationnel

1. Le fournisseur remet un lot de tickets physiques au receveur.
2. Le receveur enregistre et valide la réception.
3. Le receveur attribue des quantités aux vendeurs.
4. Le vendeur déclare les ventes.
5. Le vendeur peut demander le retour des tickets invendus ; le receveur valide le retour.
6. Le receveur enregistre les versements, y compris partiels.
7. Le système calcule les stocks, les soldes et les commissions.

## Règles de calcul

- **Commission vendeur :** calculée sur les ventes validées, indépendamment du versement.
- **Commission receveur :** calculée sur les montants effectivement versés et validés, au prorata des versements partiels.
- **Stock :** calculé à partir des mouvements validés ; aucune modification arbitraire du stock.
- **Traçabilité :** les opérations validées ne sont pas supprimées silencieusement ; toute correction doit être auditée et effectuée par contre-écriture.

## Rôles

- Super Administrateur
- Receveur
- Vendeur

Le fournisseur est un tiers référencé dans le système.

## Démarrage de l'API

Consulter [backend/README.md](backend/README.md).

1. Copier `backend/.env.example` vers `backend/.env`.
2. Renseigner la chaîne PostgreSQL Neon et un secret JWT fort.
3. Installer les dépendances avec `npm install` depuis `backend/`.
4. Générer le client Prisma : `npm run prisma:generate`.
5. Appliquer les migrations : `npm run prisma:migrate`.
6. Lancer le serveur : `npm run dev`.
7. Vérifier `GET /api/health`.

## État de la migration

La branche `feature/nodejs-migration` initialise la nouvelle API Node.js et le schéma Prisma. L'ancien socle Laravel est conservé temporairement dans les autres branches pour éviter toute perte de code. Il n'est pas le runtime cible.

**Non encore réalisés/validés :** services métier transactionnels complets, authentification et gestion des sessions, interface React, tests automatisés, migration des données, configuration Neon dédiée et déploiement. Ne pas utiliser en production avant ces étapes et une recette fonctionnelle.
