# Installation et démonstration

[Retour au projet](README.md)

## Lancer l’application

Prérequis : Docker en fonctionnement, le plugin `docker compose`, OpenSSL et un shell POSIX. Utiliser Linux, macOS ou WSL. Le premier démarrage télécharge les images et les dépendances. Docker utilise Node pour compiler les feuilles de style avec Vite, puis Apache sert les fichiers compilés. PHP, Composer et MySQL s’exécutent aussi dans Docker.

À la racine du dépôt, lancer :

```sh
sh bin/start
```

Ouvrir le [catalogue](http://127.0.0.1:8088). Au premier démarrage, le script crée `.env.docker` avec des secrets générés localement, construit l’image à partir de `composer.lock`, puis applique les migrations. En mode démo, les données fictives sont chargées uniquement si la base est neuve.

Le site écoute sur `127.0.0.1:8088`. Si ce port est pris, lancer `APP_PORT=8090 sh bin/start`. Pour une installation distante, accéder à la boucle locale du serveur par un tunnel SSH. Le port MySQL reste interne à Docker.

## Comptes de démonstration

Ouvrir la [page de connexion](http://127.0.0.1:8088/connexion). Le mot de passe commun aux comptes fictifs est la valeur `DEMO_PASSWORD` du fichier local `.env.docker`. Modifier cette valeur après le chargement ne change pas les mots de passe déjà enregistrés en base.

| Identifiant fictif | Rôle | Écran à ouvrir |
| --- | --- | --- |
| `adherent@example.test` | Adhérent | `/espace` : prêt en cours, mise de côté et historique. |
| `adherent2@example.test` | Adhérent | `/espace` : première réservation de l’œuvre liée à `MED-0001`. |
| `bibliothecaire@example.test` | Bibliothécaire | `/gestion` : prêts et retours ; `/admin` : gestion du catalogue. |
| `admin@example.test` | Administrateur | `/admin` : accès bibliothécaire, comptes et formules. |

## Vérifier l’installation

La route [`/health`](http://127.0.0.1:8088/health) doit répondre `{"status":"ok"}`. Pour vérifier que MySQL et les données de démo sont accessibles, ouvrir ensuite le catalogue et chercher « Atlas du littoral ».

Pour lancer les tests puis contrôler le schéma et les dépendances :

```sh
sh bin/configure-demo
docker compose --env-file .env.docker run --build --rm test
docker compose --env-file .env.docker run --rm test php bin/console doctrine:schema:validate
docker compose --env-file .env.docker run --rm --no-deps test composer audit --locked
```

Le service de test installe les dépendances de développement, migre la base isolée `mediatheques_test`, puis lance PHPUnit. Pour exécuter uniquement les tests de circulation :

```sh
docker compose --env-file .env.docker run --rm test sh bin/test --filter CirculationTest
```

## Arrêter ou dépanner

```sh
docker compose --env-file .env.docker stop
```

Le volume MySQL `database` conserve ses données à l’arrêt. Relancer `sh bin/start` reprend la base existante et n’écrase pas le catalogue, les prêts ou les comptes.

| Symptôme | Vérification |
| --- | --- |
| Docker n’est pas joignable | Vérifier `docker compose version` et `docker info`. |
| Port occupé | Relancer avec `APP_PORT=8090 sh bin/start`. |
| Site indisponible | Lire l’état avec `docker compose --env-file .env.docker ps`, puis les journaux avec `docker compose --env-file .env.docker logs --tail=30 app db`. |
| Accès MySQL refusé après une modification de `.env.docker` | Une base existante conserve les identifiants établis à sa création. Réutiliser les valeurs associées au volume ou effectuer la rotation dans MySQL. |
| Import ISBN indisponible | Vérifier que le conteneur accède à `openlibrary.org` en HTTPS. Le catalogue local reste accessible. |

## En dehors de la démonstration

Sur un environnement neuf, préparer `.env.docker` d’après [`.env.example`](.env.example). Définir `APP_DEMO=0`, laisser `DEMO_PASSWORD` vide et fournir des valeurs distinctes pour `APP_SECRET`, `DB_PASSWORD` et `DB_ROOT_PASSWORD`. Restreindre l’accès au fichier et utiliser un volume distinct de celui de la démo.

Après `sh bin/start`, créer le premier administrateur depuis un terminal interactif :

```sh
docker compose --env-file .env.docker exec --user www-data app php bin/console app:admin:create
```

La saisie du mot de passe est masquée ; seule son empreinte est stockée. Pour une exposition publique, la configuration doit inclure un proxy inverse HTTPS, les paramètres de confiance Symfony adaptés et une sauvegarde MySQL dont la restauration a été vérifiée.
