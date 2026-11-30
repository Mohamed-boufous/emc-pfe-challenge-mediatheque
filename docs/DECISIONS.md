# Journal des décisions

## 2026-11-30 — Modèle et périmètre

1. **Œuvre, édition, exemplaire.** Deux éditions du même roman relèvent de la même œuvre, dont elles partagent le titre de catalogue. L’édition décrit la publication (éditeur, ISBN, couverture) et l’exemplaire représente un objet physique identifié par un code d’inventaire. Un DVD ou une BD peut être catalogué sans ISBN.
2. **Réservation intersite.** La file est commune aux deux sites et porte sur l’œuvre, toutes éditions confondues. Une réservation peut être satisfaite par un exemplaire de l’autre site ; le lieu de retrait affiché est le site détenant l’exemplaire. Il n’y a pas de transfert automatique. Le personnel peut déplacer un exemplaire libre, avec une trace du départ et de l’arrivée.
3. **Mise de côté.** À l’attribution, le premier adhérent en attente obtient 72 heures pour retirer l’exemplaire. L’ordre est celui de l’enregistrement ; les lectures affichent l’échéance et les opérations de circulation libèrent les mises de côté expirées avant de servir la file. La prolongation est limitée à une, avant échéance, et bloquée tant qu’une réservation active existe pour l’œuvre.
4. **Contributeurs.** Une édition possède plusieurs contributions indépendantes (nom et rôle : auteur, traducteur, illustrateur). Deux personnes homonymes ne sont donc pas fusionnées. Les rôles et les noms peuvent varier selon l’édition.
5. **Open Library.** L’ISBN est normalisé avant rapprochement. Un titre est nécessaire pour créer une fiche ; les autres champs sont facultatifs. L’édition locale existante est préservée. Pour un ISBN inconnu, le bibliothécaire peut rattacher l’import unitaire à une œuvre identifiée ; le lot ne fusionne pas des titres sur la seule ressemblance. Chaque ligne du lot a son résultat.

Le prêt enregistre la durée de la formule au moment du départ et vérifie le quota en vigueur. Lors de sa clôture, un retard est évalué par jours de retard commencés (2 MAD/jour) ; il n’y a pas de paiement en ligne. Un exemplaire déclaré perdu ou abîmé sort de la circulation jusqu’à sa remise en service par le personnel. Les modifications de prêt et de réservation d’une même œuvre sont sérialisées au niveau MySQL, ainsi que la vérification du quota pour un même adhérent.

## 2026-11-30 — Ordre de réalisation

Le squelette Docker et le test de démarrage valident l’environnement. Le catalogue, les comptes et le back-office livrent le socle MySQL vérifiable ; la circulation s’appuie sur ce socle. Les parcours publics et les statistiques exploitent les mêmes données, puis l’import externe enrichit le catalogue. Les migrations, la démo et l’installation sont vérifiées à nouveau depuis une base vierge.

Références techniques : [Symfony 7.4](https://symfony.com/doc/7.4/index.html), [transactions et verrous Doctrine](https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/transactions-and-concurrency.html), [démarrage Docker Compose](https://docs.docker.com/compose/how-tos/startup-order/), [API Books Open Library](https://openlibrary.org/dev/docs/api/books).
