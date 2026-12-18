# Journal d'usage de l'IA individuel

**Nom et prénom :** RAKOTOARIVELO Feno Ismael  
**Numéro étudiant :** ETU004253  
**Binôme :** RABEZANAHARY Manohisoa Mahafaly (ETU004058)

## Journal

| N° | Heure | Outil | Demande | Réponse | Modifications | Vérification | Commit |
|---|---|---|---|---|---|---|---|
| 1 | 11h10 | Gemini | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` | 4 cas de l'énoncé, Ylang 14 → 16 janvier | `b73c0d8` |
| 2 | 11h35 | Gemini | Validation stricte de `2027-2-5` | Gardée | Lecture via `Dates::lire` | Départ = arrivée, test `curl` | `91d2e6c` |
| 3 | 15h05 | Gemini | Seuils d'annulation en haute saison | Modifiée | Refait selon ma table de décision | 28 juillet et 7 août 2027 | `2a6b9c0` |
| 4 | 16h10 | Gemini | Contrôle `UPDATE` sur `reservation` | Modifiée | Gardé `statut = 'ANNULEE'`, `penalite`, `remboursement`, `annulee_le` | `php -l` et schéma SQLite | `<hash>` |

## Bilan personnel

1. Repéré le `<=` de chevauchement sur le cas 10 → 14 et 14 → 16.
2. Comparaison textuelle `AAAA-MM-JJ` validée.
3. R14 : seule la nuit d'arrivée compte.

## Déclaration

- [x] Journal complet.
- [x] Code maîtrisé et explicable.