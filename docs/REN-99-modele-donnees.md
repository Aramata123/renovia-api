# REN-99 Modèle MySQL et migrations Doctrine

## Sources et décisions

Référence : [REN-99](https://mediaschool-team-bd56ajvt.atlassian.net/browse/REN-99), tickets REN-95 à REN-114 relus dans Jira, diagramme de classes transmis par l'équipe et précisions métier transmises dans cette conversation. Jira ne retourne pas de descriptions détaillées pour ces tickets. Les précisions de l'équipe complètent le diagramme lorsqu'il est moins détaillé (agences, demandes, devis et interventions).

Le backend est Symfony/MySQL ; FastAPI porte le service IA et MongoDB l'entrepôt et la collecte des images/corrections. Les identifiants ObjectId du dessin sont remplacés par des entiers générés adaptés au stockage relationnel. Les opérations du dessin concernant l'authentification, les fichiers et l'IA seront prises en charge par des services Symfony dans les tickets correspondants.

## Règles confirmées

- Trois rôles : administrateur d'agence, agent, artisan. Les noms techniques sont `ROLE_AGENCY_ADMIN`, `ROLE_AGENT`, `ROLE_ARTISAN`.
- Un artisan peut intervenir pour plusieurs agences. Un artisan ajouté par une agence conserve cette agence d'origine ; un artisan inscrit seul est identifiable et peut être contacté par plusieurs agences.
- Le carnet de chaque agence référence ses artisans partenaires et leur agrément. La sélection doit prioriser les partenaires agréés ; sinon elle utilise la proximité et la disponibilité. Ce modèle conserve les données nécessaires sans implémenter l'algorithme de sélection de REN-105.
- Un logement possède un historique de dossiers, avec un seul dossier actif à la fois. Un nouveau traitement crée un nouveau dossier.
- Une demande peut être proposée à plusieurs artisans, mais une seule acceptation est permise. Une offre acceptée n'est plus disponible aux autres.
- Demandes et devis : en attente, accepté, refusé. Interventions : en cours, à revoir, terminé.
- L'IA produit les anomalies ; REN-104 prévoit leur confirmation, rejet et modification. La distinction plus fine entre anomalie et recommandation de travaux pourra être enrichie lors du contrat IA, sans réintroduire une galerie hors périmètre.

## Entités et relations

| Entité | Données et liens principaux |
| --- | --- |
| Agency | Nom de l'agence |
| User | Email unique, hash du mot de passe, rôles ; agence facultative uniquement pour un compte artisan indépendant |
| Artisan | Compte utilisateur unique, entreprise, métier, coordonnées, tarif horaire décimal, agence d'origine facultative et disponibilité facultative |
| AgencyArtisan | Association unique agence/artisan, agrément et date d'ajout |
| InterventionZone | Zone déclarée d'un artisan, libellé, ville, code postal, région |
| Housing | Agence, référence unique dans l'agence, adresse, type et surface décimale |
| HousingCase | Logement, utilisateur créateur, titre, commentaire, dates de création et de clôture |
| Document | Dossier, importateur, type photo/état des lieux, nom, référence de stockage, MIME, taille et date de dépôt |
| Photo | Informations photo attachées à un document unique de type photo |
| Analysis | Dossier, date, version du modèle, synthèse et statut d'exécution facultatifs |
| Anomaly | Analyse source et description |
| RepairRequest | Dossier, auteur, description, date, anomalies sélectionnées, statut et artisan retenu facultatif |
| RequestRecipient | Destinataire artisan d'une demande ; une seule ligne par demande/artisan ; statut de sa réponse |
| Quote | Destinataire source, devise explicite, date et statut du devis |
| QuoteLine | Devis, description, quantité, prix unitaire hors taxes et taux de TVA en décimal |
| Intervention | Devis source unique, date et statut |

Une association Doctrine ManyToMany relie demandes et anomalies. Les autres associations sont unidirectionnelles. Le schéma comporte 16 entités et 17 tables, dont une table de liaison. Les montants restent des chaînes décimales PHP, sans calcul de total en flottants.

```mermaid
erDiagram
    Agency o|--o{ User : rattache
    User ||--o| Artisan : profil
    Agency ||--o{ AgencyArtisan : reference
    Artisan ||--o{ AgencyArtisan : partenaire
    Agency o|--o{ Artisan : origine
    Artisan ||--o{ InterventionZone : couvre
    Agency ||--o{ Housing : possede
    Housing ||--o{ HousingCase : historise
    User ||--o{ HousingCase : cree
    HousingCase ||--o{ Document : contient
    Document ||--o| Photo : specialise
    HousingCase ||--o{ Analysis : analyse
    Analysis ||--o{ Anomaly : detecte
    HousingCase ||--o{ RepairRequest : traite
    RepairRequest }o--o{ Anomaly : selectionne
    RepairRequest ||--o{ RequestRecipient : propose
    Artisan ||--o{ RequestRecipient : recoit
    RequestRecipient ||--o{ Quote : source
    Quote ||--o{ QuoteLine : detaille
    Quote ||--o| Intervention : source
```

## Contraintes et responsabilités

L'association AgencyArtisan remplace le rattachement exclusif d'un artisan à une agence. Elle permet un carnet distinct par agence sans dupliquer l'identité de l'artisan. `createdByAgency` indique l'origine du profil, pas une exclusivité de collaboration. La priorité aux partenaires agréés est une règle de recherche, pas une cascade de relations.

Deux colonnes calculées MySQL portent des index uniques :

- `housing_case.active_housing_id` vaut l'identifiant du logement tant que le dossier n'est pas clôturé, sinon NULL. MySQL autorise plusieurs NULL dans un index unique : plusieurs dossiers historiques sont possibles, mais un seul dossier actif.
- `request_recipient.accepted_request_id` vaut l'identifiant de la demande si la réponse est acceptée, sinon NULL. Deux destinataires ne peuvent donc pas enregistrer simultanément une acceptation de la même demande.

Ces colonnes ne sont jamais écrites par Doctrine. Les futurs services de REN-105 devront modifier atomiquement la réponse du destinataire, le statut de la demande et son artisan retenu dans une transaction, gérer les conflits d'unicité et bloquer les autres réponses. L'index seul n'est pas un endpoint d'acceptation complet.

Les constructeurs refusent un créateur de dossier, un importateur ou un auteur de demande d'une autre agence. Une demande ne peut sélectionner une anomalie d'un autre dossier. Ces règles supposent des objets chargés dans le même EntityManager ; elles ne remplacent pas le filtre et les voters de REN-97/REN-96.

Le modèle définit les valeurs de statut et leur état initial. Il n'implémente pas encore les transitions, la confirmation des anomalies, les permissions ni le journal de REN-108. La création d'une intervention à partir d'un devis accepté sera contrôlée par le service de REN-107. Aucune suppression en cascade n'est ajoutée avant les règles de conservation.

Les détails non définis restent ouverts pour les tickets correspondants : calcul de distance et source de disponibilité ; pièces du logement ; gravité et localisation des anomalies ; états techniques de l'analyse ; délais et révisions des devis. Les champs facultatifs n'imposent pas de valeurs métier inventées. La devise est un paramètre explicite de chaque devis.

## Environnement et migrations

MySQL `26.10.0.1` est la dernière version GA présentée par [le site officiel](https://dev.mysql.com/downloads/mysql/) au contrôle. Son manifeste Docker a été vérifié. Compose fixe cette version, expose uniquement `127.0.0.1:3307` et utilise le volume `mysql_data`. Les identifiants par défaut sont uniquement des exemples locaux. Utiliser `.env.local` pour ses propres paramètres. XAMPP peut fournir MariaDB : ne pas déclarer une version MySQL à un serveur MariaDB.

Doctrine DBAL utilise sa plateforme MySQL 8.4 pour les versions supérieures. La génération SQL et les tests de migration/persistance ont réussi sur MySQL 26.10.0.1 ; cela ne couvre pas encore les fonctionnalités des futurs endpoints.

La migration initiale `migrations/Version20261220000000.php` est générée depuis les métadonnées sans connexion, pour une base vide. `up()` crée les tables, index et clés étrangères ; `down()` les supprime. MySQL ne rend pas les changements DDL transactionnels : le rollback explicite est indispensable, mais il efface ces données. Ne pas exécuter ce rollback sur une base contenant des données à conserver.

Docker Desktop a été démarré et MySQL 26.10.0.1 installé dans le conteneur local. Une base dédiée `renovia_test` a été créée pour les vérifications, distincte de `renovia`. Les commandes exécutées sur cette base sont :

```powershell
php bin/console doctrine:migrations:migrate --env=test
php bin/console doctrine:schema:validate --env=test
```

La migration, son rollback et sa réexécution ont réussi. Doctrine confirme la synchronisation du schéma réel. `php tests/Model/verify-mysql.php` a vérifié la persistance des enums et décimaux, le partenariat avec deux agences, le refus d'un second dossier actif, la création après clôture et le refus d'une seconde acceptation. Les fixtures sont annulées par rollback de transaction. Le test ne lance pas encore deux requêtes HTTP concurrentes.

## Vérifications réalisées

```powershell
php tests/Model/verify-model.php
php bin/console doctrine:schema:validate --skip-sync
php bin/console lint:container
php bin/console lint:yaml config compose.yaml compose.override.yaml
docker compose config --quiet
composer validate --no-check-publish
```

Le script hors connexion couvre les règles de rattachement, les comptes artisans indépendants, les partenariats multiples, les statuts initiaux, les anomalies sélectionnées, les valeurs décimales, la clôture et la correspondance du SQL de migration/rollback avec les métadonnées. Le script MySQL complète ces vérifications par la persistance et les contraintes réelles. `php tests/Controller/verify-health.php` valide GET 200 JSON et POST 405 via le noyau HTTP Symfony. Le test PHPUnit historique vise désormais la bonne route, mais la suite PHPUnit reste à configurer dans REN-114.

L'installation de DoctrineMigrationsBundle a révélé des alertes sur les versions Symfony existantes. Les dépendances ont été mises à jour dans la branche 7.4 (FrameworkBundle 7.4.27) ; Composer ne signale plus d'avis de vulnérabilité après cette mise à jour.

## Git et suite

Branche `feature/REN-99-modele-donnees`. Commit et push autorisés par l'utilisatrice après les tests et la mise à jour du README. Aucune fusion automatique. La branche repose sur le commit initial REN-40 ; vérifier son intégration à develop et sa correspondance avec REN-95 avant la revue de PR.

Le socle de modélisation et la migration initiale sont testés sur MySQL. Les fonctionnalités API et les transitions des autres tickets ne sont pas livrées par ces seules entités.
