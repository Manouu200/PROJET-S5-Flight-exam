# Journal d'usage de l'IA individuel

**Nom et prénom :** RABEZANAHARY Manohisoa Mahafaly
**Numéro étudiant :** ETU4058
**Binôme avec :** RAKOTOARIVELO Feno Ismael (ETU4253)

## Journal

| N°  | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
| --- | ----- | --------------- | ----------------------------- | ------------------------------------- | ----------------- | ------------------------------------------- | -------------- |
| 1 | 12h12 | GitHub Copilot, modèle non indiqué | Comprendre l’espace de noms et écrire le contrôle SQL de disponibilité (R2) | Réponse gardée comme base; j’ai demandé une explication du code | Intégration et relecture de `Disponibilite` | Syntaxe PHP vérifiée; 7 cas R2 testés sur les données de démonstration | `4e8ae7c` |
| 2 | 18/12 17h08 | GitHub Copilot, modèle non indiqué | Écrire le comptage des séjours terminés pour la remise fidélité (R9) | Code gardé après explication | Classe `Fidelite` avec requête préparée et courriel normalisé | Rakoto = 2, Faly = 5; annulée et client inconnu = 0 | `ade9b52` |
| 3 | 18/12 17h12 | GitHub Copilot, modèle non indiqué | Coder les remises, la taxe et l’acompte en montants entiers (R8-R12) | Code gardé puis vérifié | Classe `CalculFinancier`, sans dépendance à la route d’A | Cas B, D, F et G; égalité R10 et fidélité désactivée en haute saison | `ebdbce5` |
| 4 | 18/12 17h37 | GitHub Copilot, modèle non indiqué | Relier le calcul financier à la sortie de `Tarification` | Code gardé et intégré | Ajout de `haute_saison` au résultat et méthode `calculerDevis()` | Cas B, D, E, F et G vérifiés avec les classes combinées | `25d438a` |
| 5 | 18/12 17h40 | GitHub Copilot, modèle non indiqué | Intégrer le calcul du devis dans `POST /devis` | Code gardé et intégré | Affichage des montants et du détail nuit par nuit dans la route | Cas A-H et D2 soumis en HTTP; résultats attendus obtenus | `cce5d00` |

## Bilan personnel

1. J’ai compris qu’un séjour terminé pour la fidélité est confirmé et que son départ est au plus tard la date simulée.
2. J’ai vérifié que la remise de fidélité ne s’applique pas en haute saison et que les remises ne se cumulent pas.
3. J’ai relié les calculs financiers au devis affiché par le formulaire et vérifié les cas A-H.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
