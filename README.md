# Zone-Ticket

Application de gestion de la distribution de tickets WiFi physiques.

## Périmètre fonctionnel

Zone-Ticket ne génère, ne crée et ne modifie aucun ticket WiFi. Les tickets sont préalablement produits dans MikroTik ou dans le système WiFi existant. L'application enregistre uniquement les réceptions, les transferts de stock, les ventes déclarées, les versements et les commissions.

## Circuit opérationnel

1. Le fournisseur remet un lot de tickets au receveur.
2. Le receveur enregistre la réception et contrôle la quantité.
3. Le receveur attribue des quantités aux vendeurs.
4. Chaque vendeur déclare ses ventes et ses versements.
5. Le système calcule les stocks, les écarts et les commissions.
6. Le receveur effectue le rapprochement avec le fournisseur.

## Règles essentielles

- Stock receveur = quantités reçues - quantités attribuées + retours validés.
- Stock vendeur = quantités attribuées - quantités vendues - quantités retournées.
- Commission vendeur : calculée sur toutes les quantités vendues et validées.
- Commission fournisseur/receveur : calculée uniquement sur les quantités vendues dont le règlement vendeur est effectivement encaissé et rapproché.
- Les calculs sont ventilés par forfait/tarif afin de gérer plusieurs prix de vente.
- Toute correction est tracée et nécessite un motif.
- Les opérations validées ne sont pas supprimées : elles sont annulées par une opération inverse auditée.

## Documentation

- [Architecture fonctionnelle](docs/architecture-distribution-physique.md)
- [Schéma de données SQL](database/schema.sql)

## État du dépôt

Le dépôt est initialisé avec le cahier des charges fonctionnel et le schéma relationnel de référence. L'interface, les API et les migrations du framework seront développées ensuite sur la base de cette spécification.
