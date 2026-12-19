# Zone-Ticket

Application de gestion de la distribution de tickets WiFi physiques préexistants.

## Périmètre fonctionnel

Zone-Ticket ne génère, ne crée et ne modifie aucun ticket WiFi. Les tickets sont préalablement produits dans MikroTik ou dans le système WiFi existant. L'application enregistre les réceptions, les transferts de stock, les ventes déclarées, les versements et les commissions.

## Circuit opérationnel

1. Le fournisseur remet un lot au receveur.
2. Le receveur enregistre et valide la réception.
3. Le receveur attribue des quantités aux vendeurs.
4. Le vendeur déclare les ventes.
5. Le receveur enregistre et rapproche les versements, y compris partiels.
6. Le système calcule les stocks, les soldes et les commissions.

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
- Tables de base pour fournisseurs, receveurs, vendeurs, forfaits, mouvements de stock, réceptions, attributions, ventes et versements.

Les indicateurs de commissions restent en attente du module de calcul et de clôture. Les opérations transactionnelles de réception, attribution, vente et versement sont la prochaine étape de développement. Les écrans ne doivent pas être considérés comme une version de production tant que ces flux ne sont pas implémentés et testés.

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

- [Architecture fonctionnelle](docs/architecture-distribution-physique.md)
- [Schéma relationnel de référence](database/schema.sql)
