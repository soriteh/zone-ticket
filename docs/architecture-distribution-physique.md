# Architecture fonctionnelle — Distribution de tickets WiFi physiques

## 1. Objectif et limites

Le module gère le circuit commercial des tickets WiFi physiques déjà générés à l'extérieur de Zone-Ticket (MikroTik, contrôleur hotspot ou outil du fournisseur).

**Interdiction fonctionnelle :** aucune fonction ne doit générer un identifiant WiFi, un mot de passe, un voucher, un profil hotspot ou un ticket. Une réception correspond à une quantité remise par un fournisseur, pas à une génération de tickets.

Le suivi est réalisé par forfait et par lot de réception. Si un jour le suivi unitaire est nécessaire, les numéros de tickets pourront être importés depuis un fichier externe, sans en créer de nouveaux.

## 2. Acteurs et responsabilités

| Acteur | Responsabilités |
|---|---|
| Administrateur | Paramètres, utilisateurs, forfaits, tarifs, règles de commission, audit |
| Fournisseur | Partie externe qui remet les lots et reçoit le règlement net convenu |
| Receveur | Réceptionne les lots, contrôle les quantités, attribue le stock aux vendeurs, encaisse leurs versements et suit sa commission |
| Vendeur | Consulte son stock attribué, déclare les ventes, remet les recettes et consulte sa commission |

Les fournisseurs sont des tiers enregistrés. Le receveur et les vendeurs sont des utilisateurs internes avec des rôles et des permissions.

## 3. Cycle opérationnel

### 3.1 Réception fournisseur

Le receveur ouvre une réception avec une référence, un fournisseur, une date et un ou plusieurs forfaits. Chaque ligne contient le forfait, la quantité reçue et le prix de référence.

États : brouillon → validée. Une réception validée augmente le stock du receveur. Elle ne peut pas être supprimée ; une correction passe par une annulation motivée et une écriture inverse.

### 3.2 Attribution au vendeur

Le receveur crée un bordereau d'attribution pour un vendeur. Chaque ligne précise le forfait et la quantité remise. La validation est atomique : le stock disponible du receveur est vérifié et décrémenté au même moment où le stock du vendeur est crédité.

Une attribution ne peut pas dépasser le stock disponible. Les retours vendeur au receveur sont enregistrés comme mouvements distincts, avec quantité, date et motif.

### 3.3 Déclaration des ventes

Le vendeur déclare les quantités vendues par forfait et par période (journée ou session). Le système vérifie que la quantité déclarée ne dépasse pas son stock disponible.

Une vente validée diminue le stock vendeur et augmente les quantités vendues cumulées. Les corrections sont faites par annulation/contre-écriture, jamais par suppression silencieuse.

### 3.4 Versement vendeur

Un versement contient une référence, une date, un mode de paiement, un montant reçu et les lignes d'affectation aux ventes/forfaits concernés.

Le versement doit être rapproché des ventes. Il peut être partiel. Le montant non affecté reste en avance à rapprocher ; il ne doit pas déclencher de commission fournisseur/receveur tant qu'il n'est pas affecté à des ventes éligibles.

Pour un forfait donné :
- montant attendu = quantité vendue × prix de vente unitaire ;
- montant encaissé = somme des affectations de versements validées ;
- taux de règlement = minimum(1, montant encaissé affecté / montant attendu) ;
- quantité réglée éligible = quantité vendue × taux de règlement. Les fractions sont conservées pour gérer les versements partiels au prorata.

Les calculs sont faits séparément par forfait afin d'éviter de compenser un impayé d'un forfait par un excédent d'un autre.

## 4. Règles de stock

Les quantités sont calculées à partir des mouvements validés, pas saisies manuellement dans des champs de stock modifiables.

- Stock receveur = réceptions validées − attributions validées + retours vendeurs validés − retours fournisseurs validés.
- Stock vendeur = attributions validées + retours reçus du receveur − ventes validées − retours au receveur.
- Quantité attribuée cumulée = total des attributions validées, distincte du stock restant.
- Quantité vendue = total des ventes validées.
- Quantité restante vendeur = stock vendeur calculé.
- Quantité non justifiée = quantité vendue × prix unitaire − versements affectés (présentée en montant et en équivalent tickets).

Ne jamais confondre « quantité attribuée » (cumul historique) et « stock restant » (solde actuel).

## 5. Commissions

Deux règles indépendantes, configurables par forfait et avec une période de validité.

### 5.1 Commission vendeur

Base : quantité totale de tickets vendus et validés, que le vendeur ait déjà versé ou non.

Formules possibles :
- montant fixe par ticket : quantité vendue × commission unitaire ;
- pourcentage : chiffre d'affaires des tickets vendus × taux.

### 5.2 Commission fournisseur → receveur

Base : quantité vendue **et effectivement réglée par le vendeur**, rapprochée des ventes correspondantes.

Formules possibles :
- montant fixe par ticket réglé : quantité réglée éligible × commission unitaire ;
- pourcentage : montant réglé affecté × taux.

Cette commission n'est pas calculée sur les tickets simplement attribués, ni sur les ventes non encore réglées.

### 5.3 Historisation

À la clôture d'une période, les commissions sont calculées et enregistrées dans un relevé. Chaque ligne conserve la règle, le taux/montant appliqué, la base de calcul, la quantité éligible et le montant obtenu. Une modification ultérieure de la règle ne doit pas recalculer les périodes clôturées. Toute régularisation passe par une écriture complémentaire auditée.

## 6. Écrans / modules

1. Tableau de bord : stock receveur, stock vendeurs, tickets reçus, attribués, vendus, restants, recettes attendues, encaissées, impayés et commissions.
2. Fournisseurs : fiches, historique des réceptions, relevés et règlements.
3. Forfaits & tarifs : libellé, durée, prix public, statut.
4. Réceptions : bordereaux, validation, historique.
5. Vendeurs : profil, statut, stock par forfait, ventes, versements, commissions.
6. Attributions : bordereaux receveur → vendeur, retours.
7. Ventes : déclaration par vendeur, date, forfait et quantité.
8. Versements : saisie, justificatif, affectation, rapprochement, reste à verser.
9. Commissions : règles, calculs, relevés vendeur et receveur.
10. Rapports : journalier, mensuel, par fournisseur, receveur, vendeur et forfait.
11. Audit : historique des créations, validations, annulations et changements de paramètres.

## 7. Indicateurs du tableau de bord

- Tickets reçus sur la période.
- Tickets attribués (cumul) et stock disponible chez le receveur.
- Tickets attribués aux vendeurs et stock restant par vendeur.
- Tickets vendus.
- Montant théorique des ventes.
- Montant réellement versé.
- Solde à recouvrer.
- Commission vendeur due.
- Commission fournisseur/receveur acquise sur les quantités réglées.

Tous les indicateurs doivent être filtrables par période, fournisseur, receveur, vendeur et forfait.

## 8. Contrôles et sécurité

- Transactions SQL pour valider réception, attribution, vente, retour et versement.
- Verrouillage des lignes de stock pendant les contrôles de disponibilité.
- Clés étrangères, contraintes positives et références uniques.
- Permissions par rôle et filtrage des données par receveur/vendeur.
- Montants en GNF stockés en DECIMAL, jamais en nombres flottants.
- Dates enregistrées avec fuseau UTC et affichées selon le fuseau configuré.
- Journal d'audit append-only ; pas de suppression physique des opérations validées.
- Les exports et reçus portent un numéro de référence unique.

## 9. Exemple de calcul

Réception : 1 000 tickets d'un forfait à 5 000 GNF.

Attributions : vendeur A = 300, vendeur B = 250, vendeur C = 200. Stock receveur = 250.

Le vendeur A vend 120 tickets : stock restant A = 180. Il verse 400 000 GNF, soit 80 tickets réglés à 5 000 GNF.

- Commission vendeur A : calculée sur 120 tickets.
- Commission fournisseur/receveur liée à A : calculée sur 80 tickets réglés.
- 40 tickets vendus restent à recouvrer ; ils n'ouvrent pas encore droit à la commission fournisseur/receveur.

## 10. Structure technique de référence

Le dépôt est initialisé avec un schéma SQL MySQL 8 et une spécification métier. L'implémentation applicative recommandée est Laravel (PHP) avec une interface Bootstrap, une API authentifiée et une base relationnelle. Le schéma doit être converti en migrations Laravel avant la mise en production.
