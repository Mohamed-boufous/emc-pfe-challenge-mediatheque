# Instructions aux assistants IA — PFE EMC, sujet 4

## Méthode de travail

Le sujet retenu est la gestion d’un réseau de médiathèques. Modifie et versionne les sources dans la copie locale. Synchronise les fichiers à vérifier vers la VM de travail et exécute l’application, Composer, les migrations et les tests exclusivement sous Docker sur la VM. Ne transfère que le contenu prévu pour le projet.

Fais des commits locaux par fonctionnalité vérifiée avec les préfixes `feat:`, `fix:`, `chore:`, `test:` ou `docs:`. Le premier commit contient le squelette. Conserve l’historique intact ; la publication GitHub est réservée au propriétaire. Ne versionne ni secrets, ni configuration réelle d’environnement, ni données personnelles.

## Documents de référence

- Dans l’archive locale : `md/00-demarche.md` (règlement) et `md/sujet-4-mediatheque.md` (périmètre et exigences).
- [Consignes projet](docs/CONSIGNES-PROJET.md) : sources de vérité, conception, documentation et conteneurisation.
- [Stratégie de tests](docs/STRATEGIE-TESTS.md) : couverture par fonctionnalité, environnement et critères de validation.

## Utiliser Agent Skills dans OpenCode

Quand une tâche est autorisée, charge avec l’outil `skill` les IDs pertinents pour cette tâche. Les skills et leurs références sont installés dans `.opencode/skills/`.

| Tâche | Skills à privilégier |
| --- | --- |
| Préciser la spécification et découper les tâches | `spec-driven-development`, `planning-and-task-breakdown` |
| Vérifier un choix Symfony, Doctrine, MySQL, Docker ou Open Library | `source-driven-development` |
| Ajouter un comportement ou corriger un bug | `incremental-implementation`, `test-driven-development` ; `debugging-and-error-recovery` en cas d’échec inexpliqué |
| Documenter une décision ou préparer les commits | `documentation-and-adrs`, `git-workflow-and-versioning` |
| Revoir les accès, les entrées et la cohérence du code | `security-and-hardening`, `code-review-and-quality` |
| Vérifier la livraison conteneurisée | `shipping-and-launch`, en l’appliquant au rendu du challenge |

Source : [addyosmani/agent-skills, révision `e997ac5`](https://github.com/addyosmani/agent-skills/tree/e997ac5b9a74eab332d5e9793bb38a38c8cfdd74), licence MIT. La copie des skills est locale à l’éditeur.
