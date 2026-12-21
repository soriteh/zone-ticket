# Zone-Ticket — Guide métier et règles de gestion

## 1. Finalité et périmètre

Zone-Ticket est un outil de suivi administratif et financier de la distribution de tickets WiFi **physiques déjà existants**.

L'application ne doit jamais :
- créer, générer, fabriquer ou modifier un ticket WiFi ;
- générer un code, un identifiant, un mot de passe ou un voucher ;
- se connecter au hotspot pour produire des accès.

Les tickets sont remis par un fournisseur et suivis par forfait et par quantité. Le suivi unitaire éventuel se limite à l'enregistrement/import de références déjà existantes, sans création de tickets.

## 2. Circuit de distribution

```mermaid
flowchart TD
    F[Fournisseur] -->|Remise d'un lot physique| R[Receveur]
    R -->|Bordereau d'attribution| V1[Vendeur A]
    R -->|Bordereau d'attribution| V2[Vendeur B]
    R -->|Bordereau d'attribution| V3[Vendeur C]
    V1 --> S1[Déclaration des ventes]
    V2 --> S2[Déclaration des ventes]
    V3 --> S3[Déclaration des ventes]
    S1 --> P[Versements au receveur]
    S2 --> P
    S3 --> P
    P --> C[Calcul des soldes et commissions]
    C --> B[Clôture et rapports]
```

### Rôles

| Rôle | Responsabilités |
|---|---|
| Administrateur | Paramétrage, comptes, forfaits, tarifs, règles, supervision et audit |
| Fournisseur | Tiers qui remet les tickets physiques et supporte la commission due au receveur selon le contrat |
| Receveur | Réception, contrôle du stock, attribution aux vendeurs, réception des versements et suivi de sa commission |
| Vendeur | Réception des attributions, déclaration des ventes, versements et suivi de sa commission |

Chaque vendeur est rattaché à un receveur. Un vendeur ne consulte que ses opérations ; un receveur ne consulte que son périmètre et ses vendeurs, sauf permission administrative.

## 3. Modules applicatifs

1. **Tableau de bord** — indicateurs globaux et filtres par période, fournisseur, receveur, vendeur et forfait.
2. **Fournisseurs** — coordonnées, statut, historique des lots et relevés de commissions.
3. **Forfaits et tarifs** — référence du forfait, libellé, durée, prix de vente, devise et statut.
4. **Receveurs** — comptes, statut, stock détenu, vendeurs rattachés et historique.
5. **Vendeurs** — comptes, rattachement au receveur, stock, ventes, versements et commissions.
6. **Réceptions fournisseur** — bordereaux des quantités physiques remises au receveur.
7. **Attributions** — bordereaux de transfert du receveur vers un vendeur.
8. **Ventes** — déclarations par vendeur, période et forfait, avec validation.
9. **Retours** — restitution des invendus du vendeur au receveur, avec motif et validation.
10. **Versements** — encaissements, paiements partiels, justificatifs et affectation aux ventes.
11. **Commissions** — règles distinctes vendeur et receveur, calculs, relevés, clôtures et paiements.
12. **Rapports et audit** — journaux, états journaliers/mensuels, exports et historique des actions.

## 4. Cycle opérationnel détaillé

### 4.1 Réception des tickets

Le receveur enregistre un bordereau comportant au minimum : numéro de réception, fournisseur, date, forfait, quantité reçue et observations.

- En brouillon, aucun stock n'est crédité.
- À la validation, la quantité est ajoutée au stock du receveur.
- Une réception validée n'est jamais supprimée silencieusement.
- Toute correction passe par une annulation motivée et une écriture inverse traçable.

### 4.2 Attribution aux vendeurs

Le receveur choisit un vendeur et saisit les quantités par forfait.

À la validation, dans une transaction SQL :
1. verrouiller le stock concerné ;
2. vérifier que le stock disponible est suffisant ;
3. débiter le stock du receveur ;
4. créditer le stock du vendeur ;
5. enregistrer le bordereau et les mouvements associés.

Une attribution ne peut jamais rendre le stock du receveur négatif.

### 4.3 Déclaration des ventes

Le vendeur déclare, par date/période et forfait, la quantité réellement vendue. La déclaration est contrôlée puis validée par un utilisateur autorisé.

La validation :
- vérifie le stock disponible du vendeur ;
- débite son stock ;
- enregistre la quantité vendue et le prix unitaire applicable à cette date ;
- conserve une trace de l'auteur et du validateur.

Le prix appliqué à une vente est historisé : une modification future du tarif ne réécrit pas les anciennes ventes.

### 4.4 Retours d'invendus

Le vendeur peut demander le retour de tickets non vendus. Le receveur contrôle et valide le retour. Seule la validation crédite le stock du receveur et débite celui du vendeur. Un retour n'est pas une vente et ne génère aucune commission de vente.

### 4.5 Versements des vendeurs

Le vendeur remet tout ou partie des recettes au receveur. Chaque versement contient une référence, une date, un montant, une devise, un mode de paiement et, si disponible, un justificatif.

Un versement validé doit être affecté à une ou plusieurs lignes de ventes. Les contrôles doivent empêcher :
- d'affecter plus que le montant reçu ;
- d'affecter plus que le solde dû d'une vente ;
- de valider deux fois le même versement ;
- de déclencher une commission receveur sur un versement non validé ou non rapproché.

Un versement partiel reste partiel : le solde non payé demeure dû et la commission receveur est calculée au prorata du montant réellement affecté.

## 5. Calculs de stock et de suivi

Les soldes sont calculés à partir des mouvements validés. Aucun utilisateur ne saisit directement une valeur de stock.

Pour chaque forfait :

- **Stock receveur** = réceptions validées − attributions validées + retours vendeurs validés − retours fournisseur validés.
- **Stock vendeur** = attributions validées + retours reçus − ventes validées − retours au receveur.
- **Total reçu** = somme des quantités des réceptions validées.
- **Total attribué** = somme historique des attributions validées. C'est un cumul, pas un stock restant.
- **Total vendu** = somme des quantités des ventes validées.
- **Restant chez le receveur** = stock receveur disponible.
- **Restant chez chaque vendeur** = stock vendeur disponible.
- **Reste à verser** = montant des ventes validées − versements validés affectés.

Le tableau de bord doit toujours distinguer les quantités cumulées (reçues, attribuées, vendues) des stocks disponibles à l'instant T.

## 6. Règles de commissions — deux calculs indépendants

Les règles sont configurables par forfait et période de validité. Elles sont historisées au moment du calcul. Les deux commissions ne doivent jamais être confondues.

### 6.1 Commission du vendeur

La commission vendeur est calculée sur **la quantité totale vendue et validée**, sans attendre que le vendeur ait entièrement versé les recettes.

Formules configurables :
- montant fixe par ticket : quantité vendue validée × commission unitaire ;
- pourcentage : montant brut des ventes validées × taux vendeur.

Le versement du vendeur ne réduit pas la base de sa commission. Une vente annulée ou invalidée est exclue.

### 6.2 Commission fournisseur → receveur

Cette commission est due par le fournisseur au receveur. Sa base est limitée aux tickets vendus **et effectivement réglés par les vendeurs**, sur la base des versements validés et affectés aux ventes correspondantes.

Pour une ligne de vente :
- montant de vente = quantité vendue × prix unitaire historisé ;
- montant réglé éligible = somme des versements validés affectés à cette ligne ;
- taux de règlement = minimum(1, montant réglé éligible / montant de vente) ;
- quantité équivalente réglée = quantité vendue × taux de règlement.

La quantité équivalente réglée permet de gérer les versements partiels au prorata, sans attendre le règlement intégral d'un lot. Le cumul des montants affectés ne peut jamais dépasser le montant de vente.

Formules configurables :
- montant fixe par ticket réglé : quantité équivalente réglée × commission unitaire receveur ;
- pourcentage : montant réglé éligible × taux receveur.

Les tickets seulement attribués, les ventes non réglées et les versements non affectés n'ouvrent aucun droit à cette commission.

### 6.3 Exemple chiffré

Un vendeur reçoit 300 tickets à 5 000 GNF et en vend 120.

- Stock restant vendeur : 180 tickets, avant tout retour.
- Ventes brutes : 120 × 5 000 = 600 000 GNF.
- Versement validé et affecté : 400 000 GNF.
- Taux de règlement : 400 000 / 600 000 = 66,6667 %.
- Quantité équivalente réglée : 120 × 66,6667 % = 80 tickets.

Conséquences :
- commission vendeur : calculée sur 120 tickets vendus ;
- commission fournisseur → receveur : calculée sur 80 tickets équivalents réglés ;
- solde à recouvrer : 200 000 GNF.

Si le vendeur règle ensuite les 200 000 GNF restants, la base de commission receveur est complétée jusqu'à 120 tickets équivalents, sans recalculer ni dupliquer les commissions déjà acquises.

### 6.4 Clôture et paiement des commissions

Cycle recommandé : calcul provisoire → contrôle → validation/clôture → paiement.

Chaque relevé conserve le bénéficiaire, la période, la règle appliquée, le taux, la base, la quantité éligible, le montant et les références des ventes/versements sources. Une période clôturée est immuable ; une correction passe par une régularisation auditée. Un même versement ou une même vente ne peut être commissionné deux fois.

## 7. Indicateurs du tableau de bord

- Quantités reçues, attribuées, vendues et restantes.
- Stock disponible du receveur et de chaque vendeur.
- Montant brut des ventes.
- Montants versés et rapprochés.
- Reste à recouvrer par vendeur.
- Commission vendeur calculée sur ventes validées.
- Commission receveur acquise sur montants réellement réglés.
- Commissions clôturées, payées et restant à payer.

## 8. Modèle de données de référence

| Entité | Rôle |
|---|---|
| users / receivers / sellers | Comptes et relations entre acteurs |
| suppliers | Fournisseurs externes |
| wifi_plans | Forfaits et prix courants |
| supplier_receipts / supplier_receipt_lines | Réceptions physiques et lignes |
| seller_allocations / seller_allocation_lines | Attributions au vendeur |
| sales_reports / sales_report_lines | Déclarations de ventes validées |
| seller_returns / seller_return_lines | Retours d'invendus |
| seller_remittances / remittance_allocations | Versements et rapprochement aux ventes |
| stock_movements | Journal des mouvements de stock |
| commission_rules | Règles distinctes par bénéficiaire et forfait |
| commission_statements / commission_statement_lines | Relevés de commissions figés |
| audit_logs | Journal des actions et corrections |

Le schéma SQL de référence se trouve dans `database/schema.sql`. Les migrations Laravel restent la source d'exécution de la base applicative ; toute évolution du schéma doit être portée par une migration versionnée.

## 9. Exigences techniques et contrôles

- Laravel 12, PHP 8.2+ et base relationnelle MySQL/PostgreSQL selon la configuration de déploiement.
- Transactions SQL et verrouillage des lignes lors des opérations de stock et de rapprochement.
- Quantités entières positives ; montants stockés en DECIMAL, jamais en float.
- Références de documents uniques et non réutilisables.
- Contrôle des rôles et cloisonnement strict par receveur/vendeur.
- Historique des prix, règles de commission, validations et annulations.
- Journal d'audit append-only.
- Aucun effacement physique d'une opération validée ; utiliser des contre-écritures.
- Tests obligatoires : stock insuffisant, ventes concurrentes, retours, versements partiels, rapprochement par forfait, commissions, doublons et accès non autorisés.

## 10. Critères de recette métier

1. Une réception validée augmente uniquement le stock du receveur.
2. Une attribution validée transfère la quantité du receveur au vendeur sans créer de stock.
3. Une vente validée réduit le stock vendeur et augmente le total vendu.
4. Un retour validé transfère le stock vendeur au receveur sans être compté comme vente.
5. Un versement partiel diminue le reste à recouvrer et ouvre un droit proportionnel à la commission receveur.
6. La commission vendeur reste calculée sur toutes les ventes validées, qu'elles soient payées ou non.
7. La commission receveur ne porte que sur les montants effectivement versés, validés et affectés aux ventes.
8. Aucun ticket, code ou voucher WiFi n'est créé par l'application.
9. Toute opération validée est traçable et ne peut être supprimée sans contre-écriture.
