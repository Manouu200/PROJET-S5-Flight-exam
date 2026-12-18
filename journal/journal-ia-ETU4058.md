# Journal d'usage de l'IA individuel

**Nom et prénom :** RABEZANAHARY Manohisoa Mahafaly
**Numéro étudiant :** ETU4058
**Binôme avec :** RAKOTOARIVELO Feno Ismael (ETU4253)

## Journal

| N°  | Heure | Outil et modèle      | Demande (résumé en une phrase)               | Réponse : gardée, modifiée ou rejetée                           | Vos modifications                                                                                                                  | Vérification faite (jeu d'essai, relecture)                                                      | Hash du commit |
| --- | ----- | -------------------- | -------------------------------------------- | --------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------ | -------------- |
| 1   | 12h12 | GitHub Copilot, Auto | écrire le contrôle SQL de disponibilité (R2) | Réponse gardée comme base; j'ai demandé une explication du code | J'ai intégré la classe `Disponibilite` dans `src/Disponibilite.php` et pris le temps de comprendre les conditions de chevauchement | Syntaxe PHP vérifiée; 7 cas de disponibilité testés avec les données de démonstration en mémoire | `4e8ae7c`      |

## Bilan personnel

1. J'ai compris qu'il y a chevauchement si l'arrivée existante est avant le départ demandé et que le départ existant est après l'arrivée demandée.
2. J'ai vérifié que les réservations confirmées et les fermetures bloquent, mais qu'une arrivée le jour du départ ou de la réouverture reste possible.
3. La classe de disponibilité est testée séparément; elle doit être reliée à la route `POST /devis` pour être utilisée depuis le formulaire.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
