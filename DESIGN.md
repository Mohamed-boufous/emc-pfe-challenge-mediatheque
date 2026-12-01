# Design du réseau de médiathèques

Les écrans publics et le back-office partagent le même langage visuel. Le catalogue aide à trouver une œuvre et à repérer les exemplaires libres par site. L’espace adhérent met en avant les retraits à faire et leurs échéances. Au guichet, les opérations courantes restent proches des listes de prêts et de réservations.

## Fondations

| Rôle | Valeur | Usage |
| --- | --- | --- |
| Fond | `#000000` | Page, en-tête et espace de travail |
| Surfaces | `#101010`, `#181818`, `#1F1F1F` | Panneaux, champs et survols |
| Texte | `#FFFFFF` | Titres et contenu principal |
| Texte secondaire | `#D6D3CE`, `#A3A09B` | Descriptions, métadonnées et aides |
| Accent | `#FF8A3D` | Action principale, sélection et liens ; texte noir sur le bouton orange |
| Accent clair | `#FFB27A` | Survol et focus |
| Erreur et retard | `#FF8A8A` | Message accompagné d’un libellé explicite |

**Manrope Variable** est servie avec l’application. Les titres de page et de section organisent la lecture. Les codes d’inventaire, ISBN et indicateurs utilisent des chiffres tabulaires sur le site public. L’espacement et les rayons des composants publics sont définis par les variables CSS de `assets/styles/app.css`.

## Composants et adaptation

- Les cartes du catalogue présentent le support, le titre et la disponibilité. La fiche détaille les éditions et la disponibilité par site. Les filtres et la pagination gardent leur état dans l’URL.
- Les formulaires associent une étiquette à chaque commande. Les statuts de prêt et de réservation sont indiqués par du texte ; la couleur renforce leur repérage.
- Les grilles se replient sur une colonne lorsque l’espace manque. Les tableaux larges du guichet défilent dans leur propre zone accessible au clavier. Le site se parcourt au clavier, avec un lien d’accès au contenu et un contour de focus visible.
- Les animations d’apparition et les déplacements au survol sont désactivés sur le site public quand le système demande une réduction des animations.

## Intégration

Twig rend les écrans et les formulaires Symfony côté serveur. EasyAdmin fournit ses listes et formulaires ; `assets/styles/admin.css` adapte ses variables, ses boutons, sa navigation et ses tableaux à la palette commune. Le build Docker exécute Vite et Apache sert `/build/app.css` et `/build/admin.css` avec leurs fichiers de police. Voir le [guide d’installation](INSTALL.md).
