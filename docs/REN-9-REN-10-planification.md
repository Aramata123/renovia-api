# REN-9 et REN-10 Planification du lot backend

## Portée et limites

Ce document porte uniquement sur les tickets attribués à Diallo Aramata : REN-9, REN-10 et REN-95 à REN-114. Il ne planifie pas à la place des responsables frontend, IA ou entrepôt. Les dates de livraison et les durées officielles n'ont pas été communiquées. Le Gantt est une proposition relative de séquencement, pas un engagement d'équipe ni un relevé de temps passé. La date technique 2000-01-03 sert uniquement à dessiner les jours relatifs J1, J2, etc.

## REN-9 Gantt prévisionnel relatif

Les durées ci-dessous sont des estimations de travail à revoir après les premières intégrations et la disponibilité des contrats. REN-99 a déjà une première implémentation testée ; son emplacement représente sa dépendance logique.

```mermaid
gantt
    title Proposition relative du lot backend (durées estimées)
    dateFormat YYYY-MM-DD
    axisFormat J%j
    section Socle et accès
    REN-95 Configuration API          :r95, 2000-01-03, 1d
    REN-99 Modèle et migrations       :r99, after r95, 3d
    REN-96 JWT et permissions         :r96, after r99, 2d
    REN-97 Isolation des agences      :r97, after r96, 2d
    REN-98 Protections API            :r98, after r97, 2d
    REN-100 Fixtures et sauvegardes   :r100, after r99, 1d
    section Métier
    REN-101 Comptes et invitations    :r101, after r98, 3d
    REN-102 Logements et dossiers     :r102, after r101, 2d
    REN-103 Photos et miniatures      :r103, after r102, 3d
    REN-104 Anomalies                 :r104, after r103, 2d
    REN-105 Demandes et artisans      :r105, after r104, 3d
    REN-106 Devis                     :r106, after r105, 3d
    REN-107 Interventions             :r107, after r106, 2d
    REN-108 Workflow et historique    :r108, after r107, 2d
    section Intégrations
    REN-109 File de tâches            :r109, after r98, 2d
    REN-110 Client IA                 :r110, after r109, 2d
    REN-111 Compte rendu IA           :r111, after r110, 2d
    REN-112 Collecte MongoDB          :r112, after r111, 2d
    REN-113 Notifications             :r113, after r108 r109, 2d
    section Qualité continue
    REN-114 Tests et documentation    :r114, after r95, 35d
```

Les tests et la documentation sont réalisés à chaque étape ; la ligne REN-114 couvre ce travail transversal, sans supposer une disponibilité permanente. La réception réelle des intégrations IA/VM4/SMTP dépend des équipes concernées, sans date inventée.

## REN-10 Réseau de dépendances PERT

```mermaid
flowchart TD
    A[REN-95 Socle Symfony] --> B[REN-99 Données et migrations]
    B --> C[REN-96 JWT et rôles]
    B --> F[REN-100 Fixtures et sauvegardes]
    C --> D[REN-97 Isolation agences]
    D --> E[REN-98 Protections]
    E --> G[REN-101 Comptes et invitations]
    G --> H[REN-102 Logements et dossiers]
    H --> I[REN-103 Photos]
    I --> J[REN-104 Anomalies]
    J --> K[REN-105 Demandes]
    K --> L[REN-106 Devis]
    L --> M[REN-107 Interventions]
    M --> N[REN-108 Workflow et historique]
    E --> Q[REN-109 Messenger]
    Q --> R[REN-110 Client IA]
    R --> S[REN-111 Résultats IA]
    S --> T[REN-112 Collecte VM4]
    N --> U[REN-113 Emails]
    Q --> U
    IA[Contrat et service fournis par équipe IA] -.-> R
    VM[Contrat de collecte fourni par équipe entrepôt] -.-> T
    SMTP[Configuration SMTP de l'équipe] -.-> U
    A --> V[REN-114 Tests et documentation continus]
    F --> W[Recette du lot backend]
    T --> W
    U --> W
    V --> W
```

Ce réseau est qualitatif. Aucun chemin critique officiel ni marge n'est calculé : il faudrait d'abord valider les durées, disponibilités et dépendances externes. Le diagramme montre les dépendances, pas un avancement fictif.
