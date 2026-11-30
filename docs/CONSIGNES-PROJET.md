# Consignes de conception et de livraison — Médiathèques EMC

Ces consignes complètent la méthode de travail dans [`AGENTS.md`](../AGENTS.md). Les cinq niveaux sont cumulatifs. La pile imposée est Symfony 7.4, PHP 8.2 ou plus, MySQL 8, Doctrine ORM et migrations. Le choix du front reste libre.

## Une source de vérité par type d’information

| Information | Référence à utiliser |
| --- | --- |
| Exigences du challenge | Dans l’archive originale : `md/00-demarche.md` et `md/sujet-4-mediatheque.md`. Les versions PDF reproduisent les mêmes énoncés. |
| Choix métier laissés ouverts | `docs/DECISIONS.md` : décision datée, justification, conséquences. Consigner ici les réponses aux cinq questions de l’énoncé. Signaler une décision antérieure remplacée et lier sa remplaçante. |
| Schéma installé | Les migrations Doctrine versionnées reconstruisent le schéma MySQL depuis une base vide et le font évoluer. Garder le mapping ORM cohérent avec ce schéma. `docs/MODELE.md` l’explique avec un diagramme. |
| Données métier et indicateurs | MySQL est la référence pour le catalogue local, les exemplaires, les prêts et les réservations. Calculer la disponibilité et les indicateurs à partir des faits enregistrés. Toute projection éventuelle doit pouvoir être recalculée. |
| Comportement d’une dépendance | Vérifier la documentation officielle de la version utilisée : [Symfony 7.4](https://symfony.com/doc/7.4/index.html), [Doctrine ORM](https://www.doctrine-project.org/projects/doctrine-orm/en/stable/index.html), [MySQL](https://dev.mysql.com/doc/), [Docker Compose](https://docs.docker.com/compose/) et [Open Library](https://openlibrary.org/developers/api). Lier la page précise dans le journal des décisions lorsqu’elle motive un choix. |

Open Library est une source d’enrichissement. Le catalogue local reste utilisable si le service est indisponible. Documenter la règle de rapprochement par ISBN et le traitement des métadonnées manquantes ou contradictoires avant de développer l’import.

## Conception

- Séparer œuvre, édition et exemplaire physique. Rendre explicites le site, la formule d’abonnement et les règles de disponibilité. Documenter les relations et les cas ambigus dans les documents de référence indiqués ci-dessus.
- Centraliser chaque règle métier côté serveur. L’interface et le back-office passent par les mêmes opérations de prêt, de retour ou de réservation. Garder les contrôleurs et les écrans centrés sur leur rôle : recevoir l’entrée, appeler l’opération et présenter le résultat.
- Faire respecter les contraintes qui peuvent l’être par la base. Pour les opérations sensibles aux accès simultanés, vérifier les invariants et écrire les changements dans une même transaction, avec le contrôle de concurrence adapté. Une opération refusée en cours de traitement laisse un état cohérent.
- Valider les entrées et vérifier les droits côté serveur, y compris l’accès aux ressources d’un autre adhérent. Protéger les formulaires d’écriture contre les requêtes forgées lorsqu’ils utilisent des sessions. Réserver aux environnements de démo des comptes et données fictifs.
- Pour Open Library, prévoir un délai d’attente borné, une réponse exploitable en cas d’échec et un réimport sans doublon ni écrasement silencieux des données locales. Traiter les cas d’import unitaire et par lot selon les décisions documentées.

## Avancer et documenter

- Avant une fonctionnalité, identifier le niveau concerné, les règles du sujet, les décisions nécessaires et les critères d’acceptation. Livrer par étapes vérifiables : comportement, migration éventuelle, tests et documentation associée.
- Respecter le calendrier Git du challenge : dépôt public dès le premier jour, premier commit dès le squelette, commits ciblés au fil de l’eau et historique de la branche principale conservé intact.
- Tenir à jour `README.md` (démarrage, niveaux réellement atteints et travail restant), `docs/MODELE.md` (diagramme et choix), `docs/DECISIONS.md` (hypothèses et justifications), `tests/` et `.env.example`. Ajouter `INSTALL.md` au niveau 5. Le `README.md` renvoie aux documents détaillés.
- Garder des traces de l’usage de l’IA et des vérifications effectuées pour le bonus. Avant tout partage, retirer les secrets et données personnelles du dépôt et des traces.

## Docker et exigences de livraison

- Au niveau 5, fournir un environnement Docker Compose reproductible : PHP/Symfony, serveur web et MySQL démarrent avec `docker compose up` ou une commande équivalente documentée. Utiliser des versions explicites pour les images et versionner `composer.lock`. Attendre la disponibilité réelle de MySQL avant les opérations qui en dépendent et persister ses données dans un volume.
- Prévoir l’application des migrations et le chargement des données de démo automatiquement ou par une commande unique, conformément à l’énoncé. La relance ne doit pas effacer les données existantes. Isoler les bases de test et de démo de toute base de production et séparer la configuration des environnements.
- Décrire les variables dans `.env.example` avec des valeurs fictives ou des exemples sans secret. En production, utiliser des secrets injectés à l’exécution, désactiver le mode debug et les fixtures, et garder la base accessible seulement aux services autorisés.
- Dans `INSTALL.md`, préciser les prérequis, les commandes effectivement vérifiées, les comptes de démo et le dépannage courant. Valider le parcours sur un environnement propre selon la [stratégie de tests](STRATEGIE-TESTS.md#vérifier-la-livraison). Pour un déploiement réel, vérifier aussi la procédure de sauvegarde et de restauration de la base.
