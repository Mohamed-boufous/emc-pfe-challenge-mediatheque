# Stratégie de tests — Médiathèques EMC

Toute fonctionnalité livrée doit être couverte par des tests automatisés dans `tests/`. Vérifier le comportement observable : résultat, accès autorisé ou refusé, et état des données après l’opération. Utiliser PHPUnit avec les outils de test Symfony adaptés. Les scénarios ci-dessous n’établissent pas de politique métier à la place de `docs/DECISIONS.md`.

## Niveaux de test

- **Unitaires** : règles isolables (dates, quotas, calcul de pénalités, normalisation d’ISBN). Tester les valeurs limites et les erreurs pertinentes. Figer l’horloge et utiliser des données déterministes.
- **Intégration sur MySQL 8** : migrations, mapping Doctrine, requêtes, contraintes, transactions et concurrence. Utiliser une base de test isolée. Pour les cas concurrents, employer deux connexions indépendantes et synchroniser les opérations afin que le test exerce réellement le conflit.
- **Fonctionnels Symfony** : parcours par les routes normales, formulaires, rôles, recherche et indicateurs. Vérifier quelques parcours complets prioritaires, notamment le prêt puis le retour avec réservation en attente.
- **Open Library** : utiliser des réponses simulées et reproductibles pour les tests habituels. Faire une vérification réelle séparée pour confirmer le contrat externe, sans rendre la suite dépendante du réseau.

## Scénarios à couvrir par fonctionnalité

| Fonctionnalité | Vérifications attendues |
| --- | --- |
| Modèle, back-office et démo | Migrations exécutables sur une base vide, données de démonstration cohérentes et opérations de gestion des principaux objets via le back-office. |
| Adhésion et prêts | Durée et quota de la formule ; prêt accepté à la limite permise, prochain prêt refusé quand le quota est atteint. Deux tentatives concurrentes ne peuvent pas créer deux prêts actifs sur le même exemplaire. |
| Retours et réservations | Le retour sert la première réservation applicable ; respect de l’ordre en cas de concurrence et de la durée de mise de côté. Couvrir le cas intersite selon la règle retenue. |
| Prolongations | Prolongation acceptée quand les conditions sont remplies ; refus lorsqu’une réservation est en attente ou que la prolongation n’est pas autorisée. |
| Pénalités, pertes et dommages | Cas à la date d’échéance, retard selon la règle retenue, déclaration d’un exemplaire perdu ou abîmé et effet sur sa disponibilité. |
| Transferts entre sites | Transfert valide, changement de localisation au bon moment, refus d’une transition incompatible selon les règles retenues. Pas d’état partiel si l’opération échoue. |
| Comptes, rôles et espace adhérent | Vérifier les actions autorisées pour chaque rôle, les refus d’accès à des données d’un autre adhérent et l’affichage des prêts, réservations et de l’historique. |
| Recherche et statistiques | Résultats et recherche sans correspondance ; sur un jeu de données connu, vérifier le taux de rotation, les documents les plus empruntés et ceux qui ne l’ont jamais été. |
| Import ISBN, unitaire et par lot | ISBN valide ou invalide, réponse incomplète ou indisponible, réimport du même ISBN, lot contenant une entrée en erreur, rapprochement des données avec le catalogue selon la décision retenue. |

## Vérifier la livraison

1. Pour une nouvelle règle ou un correctif, commencer par un test qui échoue pour la bonne raison. Implémenter, relancer la vérification ciblée, puis lancer la suite complète avant de considérer la fonctionnalité comme terminée.
2. Avant le rendu, rejouer les migrations sur une base MySQL vierge, vérifier leur application sur l’état antérieur si le schéma a évolué, puis exécuter les tests sur une base séparée. Vérifier les parcours web annoncés comme fonctionnels.
3. Pour le niveau 5, reproduire `INSTALL.md` sur un environnement propre. Vérifier le démarrage de l’application, les migrations, les données et comptes de démonstration, puis contrôler qu’un redémarrage préserve les données.
4. Rapporter les commandes exécutées et leurs résultats réels. Signaler tout scénario non exécuté ou en échec. Ne pas annoncer un niveau validé sans vérification correspondante.
