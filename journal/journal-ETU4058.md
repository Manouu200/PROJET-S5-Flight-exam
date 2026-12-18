# Journal de bord individuel

**Nom et prénom :** RABEZANAHARY Manohisoa Mahafaly
**Numéro étudiant :** ETU4058
**Binôme avec :** RAKOTOARIVELO Feno Ismael (ETU4253)

## Journal

| N°  | Date et heure | Niveau | Tâche réalisée                                                   | Hash du commit | Jeu d'essai vérifié                                                              | Remarque                                                                                     |
| --- | ------------- | ------ | ---------------------------------------------------------------- | -------------- | -------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| 1   | 18/12 12h29   | 1      | Contrôle de disponibilité des bungalows (R2)                     | `4e8ae7c`      | 7 cas R2 : séjours de Ylang en janvier et fermeture de Vanille en mars           | Requête SQL sur les réservations confirmées et les fermetures                                |
| 2   | 18/12 14h08   | 2      | Comptage des séjours terminés pour la fidélité (R9)              | `ade9b52`      | Rakoto : 2; Faly : 5; courriel normalisé; annulée/inconnue : 0                   | Date du jour simulée : 2026-12-18                                                            |
| 3   | 18/12 14h12   | 2      | Remises, taxe et acompte (R8-R12)                                | `ebdbce5`      | Cas B, D, F, G; égalité des remises; haute saison; acompte court terme           | Calculs en ariary entiers                                                                    |
| 4   | 18/12 14h37   | 2      | Branchement des calculs financiers aux résultats de tarification | `25d438a`      | Cas B, D, E, F, G                                                                | Le résultat de tarification fournit le détail, le sous-total et l’indicateur de haute saison |
| 5   | 18/12 14h40   | 2      | Intégration du devis à `POST /devis`                             | `cce5d00`      | Cas A-H et D2 testés par HTTP                                                    | Affichage du devis et vérification des refus R2/R7                                           |
| 6   | 18/12 15h26   | 3      | Transaction de réservation `BEGIN IMMEDIATE` (R15)               | `8d2c1ac`      | `concurrence.php` : seconde connexion bloquée pendant le verrou                  | Commit/rollback gérés par la classe `Reservation`                                            |
| 7   | 18/12 15h32   | 3      | Validation et enregistrement sécurisé de la réservation          | `4498c50`      | Première réservation acceptée; doublon refusé; statut `ANNULEE` libère les dates | Essais sur base SQLite en mémoire                                                            |
| 8   | 18/12 15h43   | 3      | Démonstration de concurrence SQLite                              | `e099850`      | Sans verrou : 2 insertions; avec verrou : 1 réservation confirmée                | `php concurrence.php` exécuté avec succès                                                    |
| 9   | 18/12 16h01   | 3      | Ajout de `POST /reserver`                                        | `7fd7a0e`      | HTTP : réservation acceptée puis doublon refusé                                  | L’essai d’annulation a échoué : colonne `date_annulation` absente du schéma                  |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
| ------ | --------- | ------------------------ | ------------------- |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash      |
| ------ | ------------- | --------- |
| 1      | `niveau-1`    | `eda690d` |
| 2      |               |           |
| 3      | `niveau-3`    |           |
