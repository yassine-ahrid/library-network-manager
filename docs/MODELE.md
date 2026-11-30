# Modèle de données

```mermaid
erDiagram
    WORK ||--o{ EDITION : regroupe
    EDITION ||--o{ LIBRARY_COPY : possède
    BRANCH ||--o{ LIBRARY_COPY : héberge
```

- Une œuvre rassemble ses différentes éditions.
- Une édition porte le nom de l’éditeur et, quand il existe, un ISBN unique. Le catalogue prend aussi en charge des supports sans ISBN.
- Un exemplaire physique a un code-barres unique et appartient à un site. Deux sites peuvent avoir chacun un exemplaire de la même édition.

Pour la circulation, il reste à relier un prêt à un exemplaire et à un adhérent, et une réservation à une œuvre et à un site de retrait. Les quotas et durées seront portés par la formule d’abonnement.
