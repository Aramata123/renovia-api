# API Renovia

Backend REST Symfony du projet scolaire RENOV-AI. Cette API gère les agences, les utilisateurs, les artisans, les logements, les dossiers, les photos, les anomalies, les demandes, les devis et les interventions. Le frontend, le service IA FastAPI et l'entrepôt MongoDB relèvent des autres lots de l'équipe.

## État de livraison

Le code Symfony est disponible sur les branches de travail, sans fusion automatique dans `develop`. Voir [le suivi par ticket](docs/SUIVI-BACKEND.md). Les contrats réels FastAPI/collecte VM4 et le SMTP de l'équipe n'ont pas été fournis : les adaptateurs sont configurables et testés avec des simulations, mais leur interopérabilité réelle reste à valider. Un connecteur non configuré retourne HTTP 503 à la demande d'analyse/export.

## Prérequis

- PHP 8.2 ou supérieur avec `pdo_mysql`, `openssl`, `sodium`, `gd`, `ctype`, `iconv` et les extensions nécessaires à PHPUnit (DOM/XML/mbstring).
- Composer, Git et Docker Desktop pour l'environnement fourni.
- MySQL 26.10.0.1, Symfony 7.4, Doctrine ORM/Migrations.
- Redis et worker PHP via le profil Docker `async` ; pas d'extension Redis Windows nécessaire pour le chemin recommandé.

Ne pas confondre MySQL avec MariaDB fourni par certaines installations XAMPP. Utiliser la version réelle du serveur dans `DATABASE_URL`. Les identifiants du Compose sont des exemples de développement local.

## Installation locale sous PowerShell

```powershell
composer install
docker compose up -d --wait database mailer
$env:OPENSSL_CONF = 'C:/xampp/php/extras/ssl/openssl.cnf'
php bin/console lexik:jwt:generate-keypair --skip-if-exists
php bin/console doctrine:migrations:migrate --no-interaction
docker compose --profile async up -d --build worker outbox
php -S 127.0.0.1:8000 -t public
```

Le serveur MySQL écoute sur `127.0.0.1:3307`, l'API sur `127.0.0.1:8000`, le SMTP local Mailpit sur `127.0.0.1:1025` et sa boîte de réception sur `http://127.0.0.1:8025`. Redis n'expose aucun port public.

Configurer les vrais paramètres dans `.env.local` ou les secrets du déploiement, jamais dans le code. Les clés JWT dans `config/jwt/`, leurs phrases de passe locales, `var/`, les images et les sauvegardes sont ignorés par Git. Une phrase de passe particulière pour les clés de test peut être définie dans `.env.test.local`. En production : clés propres au déploiement, `APP_ENV=prod`, `APP_DEBUG=0`, `APP_SECRET` privé, HTTPS et configuration SMTP réelle. Le serveur PHP intégré et les exemples Compose servent au développement.

Pour arrêter les services sans supprimer les volumes : `docker compose --profile async stop`.

## Documentation et connexion

- Interface Swagger : `http://127.0.0.1:8000/api/v1/doc`.
- Document OpenAPI : `/api/v1/doc.json`.
- Santé : `GET /api/v1/health` ; `/api/health` reste compatible.
- Connexion : `POST /api/v1/auth/login` avec `email` et `password`.
- Routes protégées : `Authorization: Bearer <token>`.

Le JWT expire après une heure. Les comptes désactivés et les jetons invalides/expirés sont refusés. Les mots de passe sont hachés via Symfony et ne sont jamais renvoyés dans les profils. Les rôles fixes sont `ROLE_AGENCY_ADMIN`, `ROLE_AGENT` et `ROLE_ARTISAN`. L'administrateur d'agence hérite des droits d'agent.

## Parcours et endpoints

Les listes principales utilisent `?page=1` et une taille fixe de 20. Les suppressions avec des dépendances sont refusées avec HTTP 409, sans cascade effaçant l'historique. PUT remplace les champs modifiables ; un champ facultatif omis est remis à NULL. Les valeurs NULL explicites dans les entrées sont refusées.

| Groupe | Endpoints principaux |
| --- | --- |
| Comptes | `POST /api/v1/agencies/register`, `POST /api/v1/artisans/register`, `GET /api/v1/me`, `GET /api/v1/users`, `POST /api/v1/users/{id}/deactivate` |
| Invitations | `POST /api/v1/invitations`, `POST /api/v1/invitations/accept` |
| Artisans | `PATCH /api/v1/artisans/me`, `GET/POST /api/v1/artisans/me/zones`, `PATCH /api/v1/agency/artisans/{id}/approval`, `GET /api/v1/cases/{id}/artisan-candidates` |
| Logements | `GET/POST /api/v1/housing`, `GET/PUT/DELETE /api/v1/housing/{id}`, `PUT /api/v1/housing/{id}/coordinates` |
| Dossiers | `GET/POST /api/v1/housing/{id}/cases`, `GET/PUT/DELETE /api/v1/cases/{id}`, `POST /api/v1/cases/{id}/close` |
| Photos | `GET/POST /api/v1/cases/{id}/photos`, `GET /api/v1/photos/{id}`, `?thumbnail=1` pour la miniature |
| Analyses | `GET/POST /api/v1/cases/{id}/analyses`, `GET /api/v1/analyses/{id}` |
| Anomalies | `GET /api/v1/analyses/{id}/anomalies`, `PATCH /api/v1/anomalies/{id}`, `POST /api/v1/anomalies/{id}/decision` |
| Demandes | `POST /api/v1/cases/{id}/requests`, `GET /api/v1/requests`, `GET /api/v1/requests/{id}` |
| Boîte artisan | `GET /api/v1/recipients`, `POST /api/v1/recipients/{id}/decision`, `GET /api/v1/recipients/{id}/photos`, `GET /api/v1/recipients/{id}/photos/{photoId}` |
| Devis | `GET /api/v1/quotes`, `GET /api/v1/quotes/{id}`, `GET/POST /api/v1/recipients/{id}/quotes`, `POST /api/v1/quotes/{id}/decision` |
| Interventions | `GET /api/v1/interventions`, `GET /api/v1/interventions/{id}`, `POST /api/v1/interventions/{id}/transition` |
| Historiques | `GET /api/v1/anomalies/{id}/history`, `/requests/{id}/history`, `/quotes/{id}/history`, `/interventions/{id}/history` |
| Collecte | `POST /api/v1/analyses/{id}/dataset-export` avec `consent: true` |

### Comptes et agences

Une inscription d'agence crée son compte administrateur. Les inscriptions publiques n'acceptent pas de rôle fourni par le client. Les administrateurs invitent des agents ou artisans par email ; les invitations expirent après 24 heures et sont à usage unique. Seul le hash du code est conservé dans l'entité Invitation. Le code est envoyé par email et n'est pas retourné dans la réponse API. Un artisan déjà inscrit doit être connecté avec le compte invité pour rejoindre une autre agence.

Un artisan peut être référencé par plusieurs agences. L'agence qui l'a ajouté reste conservée comme origine, distincte des partenariats. L'agence peut modifier l'agrément de son propre lien, sans toucher à celui d'une autre agence.

### Isolation et protections

L'agence provient du compte connecté, jamais d'un paramètre libre de la requête. Le filtre Doctrine et les voters limitent les ressources de l'agence. Un artisan indépendant n'a pas accès au répertoire immobilier global : ses demandes et pièces sont exposées par un accès spécifique vérifiant son identité de destinataire.

Les entrées JSON et champs inconnus sont contrôlés, les erreurs API n'exposent ni SQL ni trace. Limite globale : 120 requêtes/minute/IP ; connexion : 5 tentatives/minute, avec les protections Symfony associées. CORS est limité à `CORS_ALLOW_ORIGIN`. Les réponses privées ont `Cache-Control: no-store`, `X-Content-Type-Options: nosniff` et un identifiant `X-Request-ID`. Les logs applicatifs ajoutés utilisent route, méthode, statut et identifiant de requête, sans corps, mot de passe ou jeton.

### Dossiers et photos

Un logement conserve plusieurs dossiers historiques mais un seul dossier actif. Une colonne calculée MySQL et un index unique imposent cette règle, y compris si deux créations concurrentes sont tentées. Après clôture, un nouveau dossier peut être créé.

L'upload utilise le champ multipart `file`. JPEG, PNG et WebP sont acceptés jusqu'à 8 Mio et 6 mégapixels. GD décode et réencode en JPEG qualité 85, grand côté limité à 1920 pixels, et crée une miniature de 320 pixels. Cette normalisation retire les métadonnées sources et ne conserve ni animations ni transparence. Les fichiers restent dans `var/storage`, hors du répertoire public, sous des noms aléatoires. Le MIME réel et les dimensions sont contrôlés ; un faux JPEG contenant du texte est refusé.

### Demandes, devis et interventions

Une demande sélectionne des anomalies confirmées de son dossier. Les partenaires agréés et disponibles de l'agence sont prioritaires. À défaut, le serveur propose les cinq artisans indépendants disponibles les plus proches ayant des coordonnées connues. Cinq est une limite technique locale. La disponibilité est déclarée par l'artisan ; aucun calendrier ni géocodage externe n'est supposé. Le classement métier automatique dépend encore de la catégorisation attendue du service IA.

Les réponses `accept`/`refuse` passent par Symfony Workflow. L'acceptation verrouille la demande dans une transaction et attribue un seul artisan ; la contrainte SQL constitue une protection supplémentaire. Le refus de tous les destinataires marque la demande refusée.

L'artisan retenu dépose un devis en devise explicite, avec ses lignes. Quantités, prix unitaires HT et taux de TVA sont des chaînes décimales. Brick Math calcule les montants exactement, arrondis par ligne à deux décimales en HalfUp. L'agence accepte ou refuse ; un devis accepté crée une intervention. Les états des demandes/devis sont `pending`, `accepted`, `refused`.

Les interventions passent de `in_progress` à `completed` par l'artisan (`complete`). L'agence peut demander `review`, donnant `needs_review` ; l'artisan reprend avec `resume`. Chaque transition est historisée avec son auteur, ses états et sa date. Les dates sont enregistrées en UTC pour garder la même référence entre Windows et les workers.

## Asynchrone, notifications et services externes

Une outbox MySQL conserve les tâches dans les transactions métier. Le service `outbox` publie périodiquement les tâches dues, puis le worker les consomme avec Messenger/Redis. Les emails nouvelle demande, devis reçu et devis accepté/refusé sont produits à partir de modèles texte. Les destinataires viennent des comptes métier, pas d'une adresse arbitraire envoyée par le client. Le worker ignore les tâches déjà délivrées. Comme pour tout SMTP, un incident après acceptation distante peut laisser une livraison incertaine ; il n'y a pas de garantie universelle d'exactement un email.

La configuration Windows propose aussi un transport Doctrine local. Pour ce mode, exécuter `php bin/console app:outbox:dispatch` puis `php bin/console messenger:consume async` dans un second terminal. Le mode Docker recommandé utilise Redis et n'exige pas `ext-redis` dans XAMPP.

Les erreurs transitoires sont réessayées trois fois, puis déposées dans `failed`. Commandes de diagnostic :

```powershell
php bin/console messenger:failed:show
php bin/console messenger:failed:retry
docker compose --profile async logs --tail=50 worker outbox
```

Vérifier la cause avant de réessayer une soumission IA incertaine : le service distant devra confirmer son contrat d'idempotence. Le client HTTP ne réessaie pas aveuglément les POST ; les GET de suivi peuvent être réessayés. Une panne brutale entre réception distante et validation locale reste un cas à traiter avec ce contrat.

Paramètres d'intégration dans `.env.local` ou les secrets du déploiement :

| Paramètre | Rôle |
| --- | --- |
| `AI_BASE_URL`, `AI_ANALYSIS_PATH`, `AI_API_KEY` | Adresse, chemin et clé du service FastAPI |
| `DATASET_COLLECTOR_URL`, `DATASET_COLLECTOR_KEY` | Collecteur HTTP proposé pour la VM4 ; protocole à confirmer |
| `MAILER_DSN`, `MAILER_FROM` | Serveur et expéditeur réels ; le développement utilise Mailpit |

Le contrat IA proposé reçoit `analysisId` et `photos` (identifiant, MIME JPEG, base64). Il renvoie soit `status: completed`, `summary`, `modelVersion`, `anomalies` (liste de descriptions), soit une référence `jobId` à suivre. L'API conserve les états `pending`, `running`, `completed`, `failed`, contrôle les résultats et ne recrée pas les anomalies d'une analyse déjà terminée. Le suivi est borné à 60 interrogations, espacées d'au moins cinq secondes. Les erreurs terminales sont signalées sur l'analyse.

Les lots sont limités à 10 photos et 10 Mio de fichiers. L'export VM4 est volontaire et exige un accord explicite dans la requête. Il contient les images normalisées et les corrections, sans coordonnées, noms ou emails de comptes. Il s'agit de pseudonymisation : des photos ou descriptions peuvent encore contenir des informations personnelles. Les règles de conservation et autorisations de réutilisation doivent être validées avec l'équipe responsable de la politique des données. Le collecteur réel et son protocole restent à confirmer ; aucun serveur MongoDB n'est installé par ce backend.

## Données de démonstration et sauvegardes

```powershell
php bin/console app:demo-data --password="Mot-de-passe-demo-123!"
php bin/console app:database:backup
```

Le jeu démo est interdit en production, n'efface rien et ne duplique pas les comptes déjà chargés. Comptes : `admin-demo@renovia.test`, `admin-b-demo@renovia.test`, `agent-demo@renovia.test`, `artisan-demo@renovia.test`, avec le mot de passe explicitement fourni. Il contient deux agences, un artisan partenaire des deux, un logement et un dossier.

Les sauvegardes SQL sont écrites dans `var/backups`, ignoré par Git. Une restauration réelle dans une base de test séparée a été vérifiée. Sauvegarder séparément `var/storage` pour conserver les fichiers photo associés aux références SQL. Les sauvegardes peuvent contenir des données personnelles et ne doivent pas être publiées.

## Tests

Avec le Compose local, créer une base isolée et y autoriser le compte de développement :

```powershell
$sql = 'CREATE DATABASE IF NOT EXISTS renovia_test; GRANT ALL PRIVILEGES ON renovia_test.* TO ''renovia''@''%'';'
$sql | docker compose exec -T -e MYSQL_PWD=local-root-change-me database mysql -uroot
php bin/console doctrine:migrations:migrate --env=test --no-interaction
composer test
composer analyse
php bin/console doctrine:schema:validate --env=test
php bin/console lint:container
php bin/console lint:yaml config compose.yaml compose.override.yaml
```

Les vrais identifiants d'un autre environnement restent dans ses fichiers locaux. Les tests de données exigent une base suffixée `_test` et annulent leurs fixtures. Les clés JWT doivent avoir été générées pour les tests d'authentification.

Vérifications réalisées : 26 tests PHPUnit / 137 assertions ; scripts du modèle et de persistance ; PHPStan niveau 5 sans erreurs ; audit Composer sans avis ; huit migrations appliquées depuis une base vide, retour arrière complet puis réinstallation et synchronisation réussis. Une sonde Redis a réellement été consommée par le worker Docker et un email asynchrone a été capturé par Mailpit local. Les services IA et VM4 sont testés avec des simulations, pas avec les services réels de l'équipe. Les contraintes d'attribution sont testées, mais la suite ne simule pas encore deux requêtes HTTP simultanées.

## Travail d'équipe

La [planification REN-9/REN-10](docs/REN-9-REN-10-planification.md) utilise des durées estimées et des semaines relatives, pas des dates officielles. La mise en commun des branches et leur fusion dans `develop` nécessitent la revue de l'équipe. Aucun merge automatique n'a été effectué.
