# Notes du binôme

**Binôme :** RAKOTOARIVELO Feno Ismael (A) et RABEZANAHARY Manohisoa Mahafaly (B)
**Groupe / classe :**Groupe B / S5

## Répartition du travail

| Niveau | Personne A                                                                                                                                | Personne B                                                                                                                                                                                     |
| ------ | ----------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1      | Validation de la demande : dates, capacité, adulte minimum et durée maximale (R1, R3, R4)                                                 | Vérification de la disponibilité du bungalow (R2)                                                                                                                                              |
| 2      | Saison et majoration du vendredi/samedi; prix de chaque nuit et durée minimale (R5 à R7)                                                  | Remise longue durée et fidélité, choix de la remise, taxe et acompte (R8 à R12)                                                                                                                |
| 3      | Annulation logique, pénalités selon le délai et la haute saison, remboursements/refus (R13-R14); table de décision et essais d'annulation | Réservation sûre : refaire les contrôles et le devis (dont fidélité R9), puis vérifier la disponibilité et insérer sous `BEGIN IMMEDIATE`, avec `COMMIT`/`ROLLBACK` et `concurrence.php` (R15) |

## Architecture choisie

- `Disponibilite` (`src/Disponibilite.php`) : vérifie en une requête SQL les chevauchements avec les réservations confirmées et les périodes de fermeture; peut ignorer une réservation par son identifiant.

## Cas limites repérés (au moins 5)

| N°  | Exigence | Cas limite                                                                | Décision prise                                            | Comment vérifié                                                         |
| --- | -------- | ------------------------------------------------------------------------- | --------------------------------------------------------- | ----------------------------------------------------------------------- |
| 1   | R2       | Ylang, du 14 au 16 janvier 2027, chevauche le séjour de Rasoa             | Refuser : une nuit est déjà réservée                      | Test avec `Base::enMemoire()` et `seed.sql` : résultat « occupé »       |
| 2   | R2       | Ylang, du 13 au 15 janvier 2027, partage une nuit avec une réservation    | Refuser : le chevauchement d'une nuit suffit              | Test en mémoire avec les données de démonstration : résultat « occupé » |
| 3   | R2       | Ylang, du 12 au 16 janvier 2027, chevauche les séjours de Rakoto et Rasoa | Refuser : le bungalow est occupé                          | Test en mémoire avec les données de démonstration : résultat « occupé » |
| 4   | R2       | Ylang, du 16 au 18 janvier 2027, arrive le jour du départ de Rasoa        | Accepter : le jour du départ n'est pas une nuit du séjour | Test en mémoire avec les données de démonstration : résultat « libre »  |
| 5   | R2       | Vanille, du 2 au 4 mars 2027, chevauche la fermeture                      | Refuser : la fermeture bloque le bungalow                 | Test en mémoire avec les données de démonstration : résultat « occupé » |
| 6   | R2       | Vanille, du 27 février au 1er mars 2027, part au début de la fermeture    | Accepter : le 1er mars est exclu du séjour demandé        | Test en mémoire avec les données de démonstration : résultat « libre »  |
| 7   | R2       | Vanille, du 8 au 10 mars 2027, arrive à la réouverture                    | Accepter : le 8 mars est la fin exclue de la fermeture    | Test en mémoire avec les données de démonstration : résultat « libre »  |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
| --------------------- | ----------------- | ------------ |
|                       |                   |              |

## Réponses aux questions

1. Deux séjours se chevauchent si `arrivee1 < depart2` et `arrivee2 < depart1`. Le jour du départ est exclu des nuits occupées; ainsi, un départ et une arrivée le même jour ne se chevauchent pas.
2. Une arrivée le jour du départ précédent est possible parce que les clients sortent généralement le matin, puis le bungalow peut être nettoyé avant l'arrivée des prochains clients. Ils n'occupent pas le bungalow pendant la même nuit.
3. Dans l'exemple C, la remise de fidélité de 8 % est applicable, mais la remise de longue durée de 10 % est plus élevée; selon R10, seule la remise la plus forte est appliquée. Dans l'exemple E, la fidélité n'est pas applicable du tout, car au moins une nuit est en haute saison; R9 l'interdit, même si Faly est fidèle.
4. La taxe est limitée aux 7 premières nuits. Pour 2 adultes, cela donne `2 000 × 2 × 7 = 28 000 Ar`; les nuits suivantes ne sont pas taxées.
5. Pour une arrivée le 14 juillet, 13 jours avant l'arrivée tombe dans le palier normal de 7 à 13 jours : pénalité de 30 %. Le 15 juillet est en haute saison, donc les seuils sont doublés; 13 jours tombe alors dans le palier haute saison de 4 à 13 jours : pénalité de 70 %.
6. Avec un `DELETE`, la gérante perdrait l'historique de la réservation (client et dates du séjour) ainsi que les informations financières d'annulation (pénalité, remboursement et reste dû). Le statut `ANNULEE` conserve cette trace sans bloquer les dates.
7. Sans verrou : A vérifie que les dates sont libres; B vérifie aussi qu'elles sont libres; A insère sa réservation; B insère la même réservation; les deux clients sont confirmés. Avec `BEGIN IMMEDIATE`, A prend le verrou d'écriture avant de vérifier. B ne peut pas faire sa vérification-écriture en parallèle; après le `COMMIT` d'A, il vérifie à nouveau, détecte l'occupation et sa réservation est refusée.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
