# Modèle de données

[Retour au projet](../README.md) · [Décisions métier](DECISIONS.md)

Une réservation porte sur **une œuvre** ; un prêt porte sur **un exemplaire**. Un adhérent peut ainsi attendre le prochain exemplaire disponible, quelle que soit son édition ou sa médiathèque. Le guichet enregistre ensuite le prêt de l’objet réellement remis.

## Catalogue et inventaire

```mermaid
erDiagram
    WORK ||--o{ EDITION : publiee_comme
    EDITION ||--o{ CONTRIBUTION : credite
    EDITION ||--o{ COPY : possede
    SITE ||--o{ COPY : conserve

    WORK {
        int id PK
        string title
        string kind
        text summary
    }
    EDITION {
        int id PK
        int work_id FK
        string isbn UK "ISBN-13 facultatif"
        string publisher
        string cover_url
    }
    CONTRIBUTION {
        int id PK
        int edition_id FK
        string name
        string role
    }
    COPY {
        int id PK
        int edition_id FK
        int site_id FK
        string barcode UK
        string physical_state
    }
    SITE {
        int id PK
        string code UK
        string name
        string address
    }
```

Une œuvre porte le titre et le type de document. Une édition décrit une publication et ses contributions : auteur, traducteur ou illustrateur. Un ISBN, lorsqu’il est renseigné, identifie l’édition. L’exemplaire possède un code d’inventaire unique, un site courant et un état physique : en état, perdu ou abîmé.

## Comptes et circulation

```mermaid
erDiagram
    MEMBERSHIP_PLAN |o--o{ LIBRARY_USER : encadre
    LIBRARY_USER ||--o{ LOAN : emprunte
    COPY ||--o{ LOAN : fait_objet_de
    LIBRARY_USER ||--o{ RESERVATION : demande
    WORK ||--o{ RESERVATION : organise_la_file
    COPY |o--o{ RESERVATION : mis_de_cote_pour
    COPY ||--o{ TRANSFER : deplace
    SITE ||--o{ TRANSFER : depart
    SITE ||--o{ TRANSFER : arrivee

    MEMBERSHIP_PLAN {
        int id PK
        string name UK
        int max_loans
        int loan_days
    }
    LIBRARY_USER {
        int id PK
        int plan_id FK "requis pour un adhérent par l’application"
        string email UK
        string name
        string role
        string password_hash
    }
    LOAN {
        int id PK
        int copy_id FK
        int member_id FK
        datetime borrowed_at
        datetime due_at
        datetime renewed_at
        datetime closed_at
        int term_days
        int penalty_cents
        string outcome
    }
    RESERVATION {
        int id PK
        int work_id FK
        int member_id FK
        int held_copy_id FK "nul tant qu’aucun exemplaire n’est attribué"
        datetime requested_at
        datetime expires_at
        datetime resolved_at
        string outcome
    }
    TRANSFER {
        int id PK
        int copy_id FK
        int from_site_id FK
        int to_site_id FK
        datetime moved_at
    }
```

| Information | Données utilisées |
| --- | --- |
| Prêt en cours | `loan.closed_at` est nul. Le prêt conserve la durée de la formule utilisée au départ et la pénalité éventuelle en centimes de MAD. |
| Mise de côté | La réservation est ouverte, un exemplaire lui est attribué et `expires_at` est encore à venir. |
| Exemplaire en rayon | L’état physique est `good` et il n’existe ni prêt ouvert ni mise de côté valide pour cet exemplaire. |
| Site courant | `copy.site_id` donne le lieu de retrait d’un exemplaire mis de côté. Chaque transfert enregistre le site de départ, le site d’arrivée et la date. |

Les horodatages sont enregistrés en UTC. L’interface affiche les dates à l’heure du Maroc.

## Intégrité et concurrence

La [migration Doctrine](../migrations/Version20261130183044.php) définit les clés étrangères et l’unicité de l’ISBN, du code d’inventaire, du code de site, du nom de formule et de l’adresse de connexion. Le back-office préserve les références utilisées par l’historique ; un exemplaire perdu ou abîmé est signalé au guichet.

Le [service de circulation](../src/Service/Circulation.php) verrouille dans MySQL la ligne de l’œuvre avant de modifier un prêt ou la file de réservation. À l’ouverture d’un prêt, il verrouille ensuite la ligne de l’adhérent avant de vérifier son quota. Cet ordre protège aussi le cas de deux emprunts simultanés d’œuvres différentes par le même adhérent. Les index ciblent les prêts ouverts par exemplaire ou par adhérent, la file par œuvre et la date de début des prêts.

## Statistiques

- **Taux de rotation** : prêts commencés sur la période divisés par le nombre d’exemplaires en état au moment du rapport. Aucun ratio n’est affiché si ce nombre est nul.
- **Œuvres les plus empruntées** : classement par nombre de prêts sur la période choisie.
- **Œuvres jamais empruntées** : œuvres représentées par au moins un exemplaire et sans prêt enregistré, toutes périodes confondues.
