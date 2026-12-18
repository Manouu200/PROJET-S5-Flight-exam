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

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
