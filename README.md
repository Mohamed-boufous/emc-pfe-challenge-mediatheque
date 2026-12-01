# Réseau de médiathèques

*PFE Challenge EMC · Sujet 4*

Deux médiathèques partagent un catalogue de livres, de bandes dessinées et de DVD. Les adhérents réservent une œuvre ; le personnel gère les exemplaires physiques, leurs prêts et leurs déplacements entre sites.

[Guide d’installation](INSTALL.md) · [Modèle de données](docs/MODELE.md) · [Décisions métier](docs/DECISIONS.md) · [Design](DESIGN.md)

## Démarrer la démonstration

Sur Linux, macOS ou Windows via WSL, avec Docker Compose et OpenSSL :

```sh
sh bin/start
```

Ouvrir <http://127.0.0.1:8088>. Sur une base vierge, le script applique la migration et charge deux sites fictifs, **240 œuvres et 274 exemplaires**. Les [comptes de démonstration](INSTALL.md#comptes-de-démonstration) sont prêts à l’emploi après le chargement.

## Un retour au guichet

Sur une démonstration neuve, l’exemplaire `MED-0001` de l’*Atlas du littoral* est en prêt et deux adhérents l’attendent.

1. Rechercher **Atlas du littoral** dans le catalogue et ouvrir sa fiche pour voir son édition et sa disponibilité par site.
2. Se connecter en bibliothécaire à `/gestion`. Pour `MED-0001`, choisir **Rendu en état**, puis **Clôturer**. La première réservation passe à « À retirer » ; la seconde reste « En attente ».
3. Se connecter avec `adherent2@example.test`. Dans `/espace`, la réservation indique la médiathèque de retrait et la date limite, fixée à 72 heures après l’attribution.

Pour essayer l’import en lot, saisir `9780140328721` et `9780140449136` sur deux lignes dans `/gestion/import-isbn`. Un deuxième envoi affiche « Édition locale conservée » pour chaque fiche déjà importée.

## Périmètre du challenge

| Niveau | Ce que le dépôt couvre |
| --- | --- |
| 1. Modéliser | Œuvres, éditions, contributeurs et exemplaires répartis entre deux sites. Migration MySQL, données de démonstration et back-office. |
| 2. Faire respecter les règles | Quotas et durées par formule, file d’attente commune, prolongations, pénalités, pertes, dommages et transferts. |
| 3. En faire un produit | Trois rôles, recherche publique, espace adhérent, guichet, administration et statistiques à `/gestion/statistiques`. |
| 4. S’ouvrir au monde | Import Open Library par ISBN, à l’unité ou par lots de 20 au maximum, avec un résultat par ligne. |
| 5. Livrer | Démarrage Docker en une commande, migrations et chargement de la démo, volume MySQL persistant et [guide d’installation](INSTALL.md). |

L’application utilise Symfony 7.4, Twig et EasyAdmin, avec Doctrine ORM et MySQL 8.4. L’image Docker exécute PHP 8.3 ; le code cible PHP 8.2 ou plus. La [suite de tests](tests/) couvre notamment les accès par rôle et les prêts concurrents avec deux connexions MySQL. Les commandes figurent dans le [guide d’installation](INSTALL.md#vérifier-linstallation).

## Limites de cette version

- Un transfert change immédiatement le site de l’exemplaire ; le trajet entre les sites n’est pas suivi.
- Les mises de côté expirées sont traitées lors d’une opération de circulation ou via **Actualiser la file** au guichet. Il n’y a pas de tâche planifiée.
- Les pénalités sont calculées en MAD. L’encaissement n’est pas intégré.
- L’import et les couvertures dépendent d’Open Library. Le catalogue local et la circulation restent utilisables si ce service est indisponible.
