# ZONE-TICKET API — Node.js

API TypeScript / Express pour le suivi de tickets WiFi physiques déjà existants. Cette API ne génère, ne crée et ne modifie jamais les identifiants de tickets WiFi.

## Prérequis
- Node.js 22+
- PostgreSQL (Neon)
- npm 10+

## Installation
1. Copier `.env.example` vers `.env`.
2. Renseigner `DATABASE_URL` et un `JWT_SECRET` aléatoire d'au moins 32 caractères.
3. Installer : `npm install`
4. Générer Prisma : `npm run prisma:generate`
5. Créer/appliquer la migration : `npm run prisma:migrate`
6. Démarrer : `npm run dev`

## Vérification
- GET `/api/health` : état de l'API.

## Sécurité et métier
- Les rôles applicatifs sont Super Admin, receveur et vendeur.
- Les opérations de stock sont représentées par des mouvements traçables.
- Les validations métier doivent être transactionnelles.
- Les ventes validées servent de base à la commission vendeur.
- Les versements effectivement validés servent de base à la commission receveur, au prorata.
- Aucun mot de passe ni secret ne doit être versionné.
- Ne pas supprimer physiquement les opérations validées : utiliser des contre-écritures et l'audit.

Le schéma Prisma constitue la base de travail initiale ; les services transactionnels, les tests métier, l'interface et la migration des données restent à réaliser et valider.