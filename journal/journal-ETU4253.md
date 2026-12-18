# Journal de bord individuel

**Nom et prénom :** RAKOTOARIVELO Feno Ismael
**Numéro étudiant :** ETU004253
**Binôme avec :** RABEZANAHARY Manohisoa Mahafaly (ETU004058)

## Journal

| N°  | Date et heure | Niveau | Tâche réalisée                                 | Hash du commit | Jeu d'essai vérifié                  | Remarque                                               |
| --- | ------------- | ------ | ---------------------------------------------- | -------------- | ------------------------------------ | ------------------------------------------------------ |
| 1   | 18/12 13h44 | 1      | Validation des dates (R1)                      | `39e3c42`      | Départ = arrivée : refus             | `2027-2-5` acceptée à tort, lecture stricte du format  |
| 2   | 18/12 13h52 | 1      | Contrôle de capacité et d'adulte (R3, R4)      | `96ad5b2`      | Vanille 2 / 5 enfants : refus        | Arrondi supérieur oublié au premier essai              |
| 3   | 18/12 14h02 | 1      | Route `POST /devis`, affichage des refus       | `aad02bd`      | 15 essais du niveau 1                | Tous réussis sauf la date invalide, testée avec `curl` |
| 4   | 18/12 14h59 | 2      | Saison de chaque nuit (R5)                     | `341c9ca`      | 4 février : basse; 15 juillet et 15 septembre : haute | Bornes de saison incluses; calcul effectué pour chaque nuit du séjour |
| 5   | 18/12 15h24 | 2      | Majoration week-end et prix entier par nuit    | `389669b`      | Vanille : 4 février = 180 000 Ar; 5 février = 216 000 Ar; 16 juillet = 324 000 Ar | Le vendredi ajoute 20 %; la majoration de saison se multiplie à celle du week-end |
| 6   | 18/12 15h36 | 2      | Ajout de l'indicateur de haute saison au calcul du séjour | `41983bd` | Séjour du 13 au 18 juillet : contient une nuit haute; séjour du 4 au 7 février : aucune | L'indicateur permet notamment d'écarter la remise de fidélité si une nuit est en haute saison |
| 7   | 18/12 15h55 | 2      | Route `POST /devis`                            | `5634ece`      | Cas de devis A-H et D2; séjour minimal de 24 au 27 décembre refusé | La route affiche les détails du devis et les refus de validation/tarification |
| 8   | 18/12 16h26 | 2      | Calcul de pénalité, remboursement et reste dû  | `90a636f`      | Arrivée le 10 janvier : annulation à 14 jours = 0 %, à 7 jours = 30 %, à 5 jours = 70 % | Pénalité calculée sur le net; remboursement et reste dû ne deviennent pas négatifs |
| 9   | 18/12 16h35 | 3      | Doublement des seuils sur la nuit d'arrivée   | `73526ac`      | Arrivée haute saison : 28 juillet (13 jours avant) = 70 %; 7 août (3 jours avant) = 100 % | Seule la saison de la nuit d'arrivée détermine le doublement des seuils |
| 10  | 18/12 16h47 | 3      | Route `POST /annuler/@id`                      | `5bfa80c`      | Annulation valide; réservation inconnue ou déjà annulée; annulation au départ ou après | Les refus sont affichés et la réservation annulée conserve ses données |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre                                                | Suite donnée (hash) |
| ------ | --------- | ----------------------------------------------------------------------- | ------------------- |
| 1      | `b73c0d8` | La requête compte deux fois les fermetures qui touchent une réservation | `7d8e3f4`           |
| 2      | `3b5a8f1` | Le pourcentage de fidélité est écrit en dur à deux endroits             | `f6e07c3`           |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash      |
| ------ | ------------- | --------- |
| 1      |               |           |
| 2      | `niveau-2`    | `845da33` |
| 3      |               |           |
