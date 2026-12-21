# Zone-Ticket

Application de gestion de la distribution de tickets WiFi physiques préexistants.

## Périmètre fonctionnel

Zone-Ticket ne génère, ne crée et ne modifie aucun ticket WiFi. Les tickets sont préalablement produits dans MikroTik ou dans le système WiFi existant. L'application enregistre les réceptions, les transferts de stock, les ventes déclarées, les versements et les commissions.

## Circuit opérationnel

1. Le fournisseur remet un lot au receveur.
2. Le receveur enregistre et valide la réception.
3. Le receveur attribue des quantités aux vendeurs.
4. Le vendeur déclare les ventes.
5. Le vendeur peut demander le retour des tickets invendus ; le receveur valide le retour.
6. Le receveur enregistre et rapproche les versements, y compris partiels.
7. Le système calcule les stocks, les soldes et les commissions.

## Stack technique

- Laravel 12 / PHP 8.2+
- MySQL 8+
- Interface Blade responsive
- Authentification par session Laravel

## Modules déjà initialisés

- Connexion et déconnexion avec régénération de session.
- Tableau de bord branché sur les agrégats de la base MySQL.
- Référentiel fournisseurs (création, consultation, activation/désactivation).
- Référentiel forfaits et tarifs (création, consultation, activation/désactivation).
- Gestion des comptes administrateur, receveur et vendeur, avec rattachement des vendeurs à leur receveur.
- Réceptions fournisseur et attributions aux vendeurs avec contrôle transactionnel des stocks.
- Déclarations de ventes avec validation et déduction du stock vendeur.
- Retours de tickets invendus avec validation et transfert du stock vendeur vers le receveur.
- Versements partiels et rapprochement avec les lignes de ventes.
- Règles et calcul des commissions vendeur et receveur : les commissions vendeur reposent sur les ventes validées ; celles du receveur reposent sur les montants effectivement versés.

Les modules sont en cours de développement. Ils doivent encore passer les tests automatisés et une recette fonctionnelle avant toute mise en production.

## Installation locale

1. Installer PHP 8.2+, Composer et MySQL 8.
2. Copier le fichier .env.example vers .env et renseigner les accès MySQL.
3. Exécuter composer install.
4. Exécuter php artisan key:generate.
5. Créer la base de données zone_ticket.
6. Exécuter php artisan migrate.
7. Lancer php artisan serve.

Créer le premier compte administrateur avec la commande interactive `php artisan zone-ticket:admin`. Le mot de passe est saisi sans être affiché ; aucun identifiant par défaut n'est fourni.

## Documentation métier

- [Guide métier et règles détaillées de distribution, stocks, versements et commissions](docs/guide-metier-regles-distribution.md)
- [Architecture fonctionnelle](docs/architecture-distribution-physique.md)
- [Schéma relationnel de référence](database/schema.sql)
