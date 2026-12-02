# Rayon — Gestion d’un réseau de médiathèques

**PFE Challenge EMC · Sujet choisi : Sujet 4 — Gestion d’un réseau de médiathèques**  
**Niveaux atteints : 1 à 5**

Deux médiathèques de quartier partagent un catalogue de livres, de bandes dessinées et de DVD. Les adhérents consultent le catalogue et réservent une œuvre ; les bibliothécaires et administrateurs gèrent les exemplaires physiques, les prêts, la file d’attente commune, les transferts intersites, l’import ISBN et les statistiques de circulation.

[Guide d’installation](INSTALL.md) · [Modèle de données](docs/MODELE.md) · [Décisions métier](docs/DECISIONS.md) · [Stratégie de tests](docs/STRATEGIE-TESTS.md) · [Design](DESIGN.md) · [Variables d’environnement](.env.example)

## Comment lancer le projet

Sur Linux, macOS ou Windows via WSL, avec Docker Compose et OpenSSL :

```sh
sh bin/start
```

Ouvrir <http://127.0.0.1:8088> (ou `APP_PORT=8090 sh bin/start` si le port est occupé). Sur une base vierge, la commande génère `.env.docker` localement, démarre MySQL 8.4 et l’application Symfony, applique la migration Doctrine et charge le jeu de démonstration : **2 sites, 2 formules d’abonnement, 5 comptes fictifs, 240 œuvres et 274 exemplaires** avec prêts en cours, retards, réservations et transferts. Relancer `sh bin/start` conserve les données existantes.

Les identifiants fictifs et le dépannage sont détaillés dans [`INSTALL.md`](INSTALL.md#comptes-de-démonstration). Pour exécuter la suite de tests automatisés et valider le schéma sur une base isolée :

```sh
sh bin/configure-demo
docker compose --env-file .env.docker run --rm test sh bin/test
docker compose --env-file .env.docker run --rm test php bin/console doctrine:schema:validate
```

## Niveaux atteints

| Niveau | Statut | Réalisation dans le dépôt |
| --- | --- | --- |
| **1. Modéliser** | Atteint | Séparation œuvre / édition / exemplaire physique, contributeurs typés, sites et formules d’abonnement. Migration MySQL, jeu de démonstration réaliste et back-office EasyAdmin (`/admin`). |
| **2. Faire respecter les règles** | Atteint | Quotas et durées par formule, file d’attente commune par œuvre (mise de côté 72 h), prolongation unique sans file active, pénalités de retard (2 MAD/jour commencé), pertes, dommages, transferts intersites, verrous transactionnels MySQL et tests PHPUnit. |
| **3. En faire un produit** | Atteint | Trois rôles (`ROLE_MEMBER`, `ROLE_LIBRARIAN`, `ROLE_ADMIN`), catalogue public avec filtres et recherche (`/`), espace adhérent (`/espace`), guichet bibliothécaire (`/gestion`), back-office (`/admin`) et statistiques (`/gestion/statistiques`). |
| **4. S’ouvrir au monde** | Atteint | Import Open Library par ISBN-10 ou ISBN-13 (`/gestion/import-isbn`), à l’unité ou par lots jusqu’à 20 ISBN, avec normalisation, préservation des éditions locales et rapport ligne par ligne. |
| **5. Livrer** | Atteint | Environnement Docker Compose reproductible (PHP 8.3 / Apache, assets compilés par Vite, MySQL 8.4 avec volume persistant, sonde `/health`) démarrable en une commande et documenté dans [`INSTALL.md`](INSTALL.md). |

## Ce qui fonctionne

- **Catalogue public (`/` et `/catalogue/{id}`)** : recherche par titre, contributeur ou ISBN, filtrage par type de support (livre, BD, DVD), site et disponibilité, pagination conservant les filtres et détail par édition et par médiathèque.
- **Espace adhérent (`/espace`)** : suivi des prêts en cours et des échéances, prolongation en ligne si aucune réservation n’attend l’œuvre, réservations avec rang dans la file ou lieu et date limite de retrait, historique des prêts et pénalités constatées.
- **Guichet de circulation (`/gestion`)** : enregistrement des prêts et des retours (en état, abîmé, perdu), attribution automatique au premier réservant, actualisation des mises de côté expirées, remise en rayon et transfert d’exemplaires disponibles entre médiathèques.
- **Import externe (`/gestion/import-isbn`)** : création d’œuvre, d’édition et des auteurs depuis l’API Open Library à l’unité (avec rattachement optionnel à une œuvre existante) ou par lot, délai réseau borné et gestion explicite des ISBN invalides, introuvables ou déjà catalogués.
- **Statistiques et administration (`/gestion/statistiques`, `/admin`)** : taux de rotation sur la période choisie, œuvres les plus empruntées, œuvres jamais empruntées, et gestion CRUD du catalogue, des exemplaires, des sites, des formules et des comptes selon le rôle.
- **Qualité et concurrence (`tests/`)** : 30 tests et 163 assertions couvrant le domaine, la circulation, le contrôle d’accès par rôle, les statistiques, l’import simulé et les emprunts concurrents via deux connexions MySQL distinctes.

## Parcours rapide de démonstration

Sur une démonstration neuve, l’exemplaire `MED-0001` de l’*Atlas du littoral* est emprunté et deux adhérents l’attendent :

1. Rechercher **Atlas du littoral** dans le catalogue public et ouvrir sa fiche pour consulter ses éditions et sa disponibilité par site.
2. Se connecter avec `bibliothecaire@example.test` (mot de passe `DEMO_PASSWORD` dans `.env.docker`) et ouvrir `/gestion`. Pour `MED-0001`, choisir **Rendu en état**, puis **Clôturer** : la première réservation passe à « À retirer », la seconde reste « En attente ».
3. Se connecter avec `adherent2@example.test` et ouvrir `/espace` : la réservation affiche la médiathèque de retrait et l’échéance fixée à 72 heures après l’attribution.
4. Pour tester l’import en lot, saisir `9780140328721` et `9780140449136` sur deux lignes dans `/gestion/import-isbn`. Un second envoi renvoie « Édition locale conservée » sans doublon.

## Ce qui reste à faire et limites connues

- **Suivi du transit intersite** : un transfert met immédiatement à jour la médiathèque de l’exemplaire ; un état intermédiaire « en transit » jusqu’à réception par le site destinataire reste à ajouter.
- **Expiration périodique en arrière-plan** : les mises de côté expirées sont libérées automatiquement lors des opérations de circulation ou via **Actualiser la file** au guichet ; il n’y a pas de tâche planifiée (`cron` / Symfony Scheduler) ni d’envoi de notifications par courriel.
- **Règlement des pénalités** : les pénalités de retard sont calculées et historisées en MAD (2 MAD par jour commencé), mais l’encaissement au guichet ou en ligne n’est pas intégré.
- **Dépendance externe Open Library** : l’import ISBN et l’affichage des couvertures distantes dépendent de la disponibilité d’Open Library ; le catalogue local et toutes les opérations de circulation restent utilisables hors ligne.

## Pile technique

Symfony 7.4 (cible PHP 8.2+, conteneur d’exécution PHP 8.3 / Apache), Twig, EasyAdmin 4, Doctrine ORM 3.5 et Doctrine Migrations, MySQL 8.4, feuilles de style et polices compilées par Vite 8, tests automatisés sous PHPUnit 11.5.
