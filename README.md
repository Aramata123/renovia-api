# API Renovia

API REST du projet scolaire RENOV-AI, développée avec Symfony. Elle porte les données métier de rénovation immobilière et communiquera avec le service IA FastAPI. MongoDB concerne l'entrepôt de données ; la base métier de cette API est MySQL.

## Technologies

- PHP 8.2 ou supérieur, extension `pdo_mysql`.
- Symfony 7.4, Doctrine ORM et Doctrine Migrations.
- MySQL 26.10.0.1 pour l'environnement Docker fourni.
- Composer ; Docker Desktop facultatif si un serveur MySQL compatible est déjà disponible.

## Travail réalisé

- Initialisation du backend Symfony et de la route `GET /api/health` (socle initial REN-40, à rapprocher de REN-95 dans le Jira actuel).
- Installation et configuration de Doctrine ORM et des migrations pour MySQL.
- REN-99 : modélisation des agences, utilisateurs, profils artisans, partenariats agence-artisan et zones d'intervention.
- Modélisation des logements, dossiers historiques, documents, photos, analyses et anomalies.
- Modélisation des demandes et destinataires, devis et lignes, interventions.
- Rôles définis : administrateur d'agence, agent, artisan. Un compte artisan peut être indépendant d'une agence et référencé par plusieurs agences.
- Statuts des demandes/devis : en attente, accepté, refusé ; interventions : en cours, à revoir, terminé.
- Migration initiale pour base vide, avec contraintes d'unicité sur le dossier actif d'un logement et sur l'acceptation d'une demande par un seul artisan.
- Montants stockés en décimal ; contrôles métier sur les rattachements aux dossiers/agences.
- Correctifs Symfony appliqués dans la branche 7.4.

Le commit REN-99 a livré le modèle. La suite locale ajoute les premiers endpoints, JWT, voters et filtre d'agence décrits ci-dessous. L'algorithme de proximité/disponibilité, les traitements IA, les transitions Workflow et les emails restent à réaliser. La présence d'un champ de statut ne signifie pas que son workflow est déjà implémenté.

Voir [le modèle et ses règles](docs/REN-99-modele-donnees.md) et [le brouillon de PR](docs/REN-99-pull-request.md).

## Installation locale sous PowerShell

```powershell
composer install
$env:OPENSSL_CONF = 'C:/xampp/php/extras/ssl/openssl.cnf'
php bin/console lexik:jwt:generate-keypair --skip-if-exists
docker compose up -d --wait database
php bin/console doctrine:migrations:migrate --no-interaction
php -S 127.0.0.1:8000 -t public
```

La configuration fournie utilise MySQL sur `127.0.0.1:3307` pour éviter le port 3306 de XAMPP. Les identifiants dans `.env` et Compose sont des exemples réservés au développement local. Pour un autre serveur, définir `DATABASE_URL` dans `.env.local`, ignoré par Git, avec la version réelle du serveur. Le service MySQL fourni possède déjà sa base `renovia` ; aucune commande de création supplémentaire n'est nécessaire.

Ouvrir `http://127.0.0.1:8000/api/health`. Pour arrêter MySQL sans supprimer ses données : `docker compose stop database`.

Les migrations initiales sont destinées à une base vide. Ne pas remplacer les migrations par `doctrine:schema:update --force`. Le retour arrière de la migration initiale supprime les tables métier et leurs données : ne l'essayer que sur une base de test jetable.

## Vérifications

```powershell
php tests/Model/verify-model.php
php tests/Controller/verify-health.php
php bin/console lint:container
php bin/console lint:yaml config compose.yaml compose.override.yaml
composer validate --no-check-publish
docker compose config --quiet
```

`verify-model.php` vérifie les règles métier, les associations Doctrine et la correspondance du SQL de migration/rollback avec les entités, sans connexion à MySQL.

Le test MySQL exige une base dédiée avec le suffixe `_test`. Avec le Docker local fourni, créer `renovia_test` et y autoriser l'utilisateur `renovia` via un compte administrateur du serveur, puis exécuter :

```powershell
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/console doctrine:schema:validate --env=test
php tests/Model/verify-mysql.php
```

`verify-mysql.php` vérifie réellement la persistance, les enums, les décimaux, les partenariats et les contraintes SQL. Ses insertions sont contenues dans une transaction annulée en fin de test. Il ne valide pas encore un endpoint d'acceptation concurrente, qui relève de REN-105.

Le script `verify-health.php` vérifie le passage par le noyau HTTP Symfony : GET retourne 200 avec un JSON de succès, POST retourne 405. La suite PHPUnit est maintenant installée et exécutable avec `php bin/phpunit` ; PHPStan avec `composer analyse`. `composer test` lance PHPUnit et les deux scripts du modèle, avec MySQL de test disponible et les migrations appliquées.

## Résultats des tests réalisés

Vérifications effectuées sur MySQL 26.10.0.1 dans une base locale dédiée `renovia_test` :

- Migration initiale exécutée, rollback exécuté sur la base de test, puis migration réexécutée avec succès.
- Métadonnées Doctrine valides et schéma réel synchronisé avec les 16 entités / 17 tables métier et de liaison.
- Persistance et relecture des enums et montants décimaux validées.
- Référencement du même artisan dans deux agences validé.
- Second dossier actif pour un logement refusé par MySQL ; nouveau dossier autorisé après clôture du précédent.
- Seconde acceptation de la même demande refusée par MySQL.
- Tests métier hors connexion et endpoint de santé réussis ; lint PHP, YAML, conteneur, Composer et Compose vérifiés.

Les données créées par `verify-mysql.php` sont annulées après chaque exécution. Le test vérifie les contraintes d'unicité mais ne simule pas encore deux requêtes HTTP concurrentes. Les décisions des demandes/devis et workflows complets restent à développer et tester dans leurs tickets.

## Suite du lot backend en développement local

Le périmètre est l'ensemble des tickets attribués à Diallo Aramata, pas uniquement REN-99. Le suivi détaillé est dans [SUIVI-BACKEND.md](docs/SUIVI-BACKEND.md). Cette section décrit les ajouts locaux après le commit REN-99 ; elle ne signifie pas que tout le lot Jira est terminé.

### Routes actuellement implémentées

| Méthode | Route | Fonction |
| --- | --- | --- |
| GET | `/api/v1/health` | Santé de l'API ; `/api/health` reste compatible |
| POST | `/api/v1/agencies/register` | Création d'agence et compte administrateur |
| POST | `/api/v1/artisans/register` | Inscription indépendante d'un artisan |
| POST | `/api/v1/auth/login` | Connexion email/mot de passe et émission JWT |
| GET | `/api/v1/me` | Profil du compte authentifié |
| GET | `/api/v1/users` | Comptes de l'agence, réservé à son administrateur |
| POST | `/api/v1/users/{id}/deactivate` | Désactivation d'un autre compte de son agence |
| GET, POST | `/api/v1/housing` | Liste paginée et création des logements |
| GET, PUT, DELETE | `/api/v1/housing/{id}` | Consultation, remplacement des données et suppression sans cascade |
| GET, POST | `/api/v1/housing/{id}/cases` | Historique paginé et création d'un dossier |
| GET, PUT, DELETE | `/api/v1/cases/{id}` | Consultation, remplacement du titre/commentaire et suppression sans cascade |
| POST | `/api/v1/cases/{id}/close` | Clôture d'un dossier |
| GET | `/api/v1/doc.json` | Document OpenAPI des routes présentes, authentification requise |
| POST | `/api/v1/cases/{id}/photos` | Upload multipart privé, champ `file`, agence du dossier obligatoire |
| GET | `/api/v1/photos/{id}` | Photo privée ; `?thumbnail=1` pour la miniature |

Les suppressions ayant des dépendances sont refusées par les clés étrangères avec HTTP 409, pour conserver les historiques. PUT remplace les champs modifiables ; un champ facultatif omis est remis à NULL. Les listes de logements/dossiers utilisent `?page=1` et une taille fixe de 20.

Les routes protégées exigent `Authorization: Bearer <token>`. Les rôles ne sont jamais acceptés dans les inscriptions publiques. Les mots de passe sont hachés via Symfony ; les profils n'exposent ni hash ni mot de passe. Les JWT expirent après une heure. Les comptes désactivés sont refusés à la connexion et lors de l'utilisation d'un jeton.

Le filtre Doctrine est activé pour les requêtes API authentifiées et son agence provient du compte connecté. Les voters complètent l'isolation. Un artisan indépendant n'a pas d'accès au répertoire immobilier d'une agence ; son futur accès aux seules demandes reçues reste à développer avec REN-105.

Les erreurs API sont rendues en JSON sans trace ni SQL. Les charges JSON sont contrôlées et les champs inconnus refusés ; la limite globale est de 120 requêtes/minute/IP, la connexion est limitée à 5 tentatives/minute. Les logs applicatifs ajoutés contiennent l'identifiant de requête, la route, la méthode et le statut, sans corps, mot de passe ou jeton. L'en-tête `X-Request-ID` permet la corrélation. CORS est limité à l'origine configurée dans `CORS_ALLOW_ORIGIN`.

Pour développer sous XAMPP, `ext-sodium` doit être activée dans le php.ini utilisé par la CLI, en plus de `pdo_mysql` et OpenSSL. Les clés JWT générées dans `config/jwt/` sont ignorées par Git. Sous Windows, `OPENSSL_CONF` aide OpenSSL à trouver son fichier de configuration. En production, utiliser des clés propres au déploiement, `APP_ENV=prod`, `APP_DEBUG=0`, un `APP_SECRET` privé et HTTPS.

La migration `Version20261220000001` ajoute l'état actif des comptes. Après récupération de ces ajouts : appliquer les nouvelles migrations en développement et en test. Tests ajoutés : 19 tests PHPUnit / 80 assertions, comprenant JWT valide/invalide, mot de passe erroné, désactivation, refus de rôle injecté, accès inter-agences, parcours logement/dossier, protections API, clients externes simulés, données de démonstration et upload/lecture miniature. PHPStan niveau 5 passe avec son extension Doctrine.

Les photos acceptées sont JPEG, PNG ou WebP, au maximum 8 Mio et 6 mégapixels. GD décode puis réencode l'image en JPEG (qualité 85, grand côté limité à 1920 pixels) et crée une miniature de 320 pixels. Cette normalisation supprime les métadonnées sources et ne conserve pas les animations ni la transparence. Les fichiers sont stockés sous un nom aléatoire dans `var/storage`, hors du répertoire public. Une fausse image avec une extension JPEG est refusée d'après son contenu. L'extension PHP GD est requise et a été activée dans le XAMPP local ; une sauvegarde du php.ini précédent est conservée dans `var/`.

Les clés JWT et leur phrase de passe locale sont conservées dans des fichiers ignorés par Git (`config/jwt/`, `.env.local`, `.env.test.local`). Le fichier `.env` versionné ne contient pas la phrase de passe générée localement.

### Démonstration et sauvegardes

Les devis sont déposés par l'artisan retenu via `POST /api/v1/recipients/{id}/quotes` avec une devise et des lignes (`description`, `quantity`, `unitPriceExclTax`, `vatRate`, valeurs décimales sous forme de chaînes). Les montants HT et TVA sont calculés exactement avec Brick Math, arrondis par ligne à deux décimales en HalfUp, puis additionnés. L'agence consulte `GET /api/v1/quotes`, le détail `GET /api/v1/quotes/{id}` et décide par `POST /api/v1/quotes/{id}/decision` (`accept`/`refuse`). Un devis accepté crée une intervention ; une demande ne peut pas avoir deux devis acceptés.

`GET /api/v1/interventions` et `GET /api/v1/interventions/{id}` sont limités à l'agence et à l'artisan concerné. L'artisan termine avec `POST /api/v1/interventions/{id}/transition` et `transition=complete`. L'agence peut demander une révision (`review`), puis l'artisan reprend (`resume`) et termine à nouveau. Les états sont `in_progress`, `needs_review`, `completed`. L'historique est disponible sur `GET /api/v1/requests/{id}/history`, `/quotes/{id}/history` et `/interventions/{id}/history` avec les mêmes restrictions d'accès.

Les demandes sont créées avec `POST /api/v1/cases/{id}/requests` (`description`, `anomalyIds`, éventuellement `artisanIds`). Les anomalies doivent être confirmées dans ce dossier. Le serveur propose d'abord les partenaires agréés et disponibles de l'agence ; sinon les cinq artisans indépendants disponibles les plus proches avec coordonnées connues. Le nombre cinq est une limite technique locale, à ajuster selon les essais. Aucun géocodage externe n'est supposé : renseigner les coordonnées via `PUT /api/v1/housing/{id}/coordinates` et `PATCH /api/v1/artisans/me` (nom, métier, disponibilité et coordonnées).

Les agents consultent `GET /api/v1/requests` ; les artisans leur boîte `GET /api/v1/recipients`. Seul l'artisan destinataire peut répondre par `POST /api/v1/recipients/{id}/decision` (`accept`/`refuse`). Le verrou de demande, les transitions et la contrainte SQL empêchent une seconde attribution. Le refus de tous les destinataires marque la demande refusée. L'accès artisan à un dossier de demande est explicitement limité aux demandes reçues ; il n'ouvre pas le répertoire immobilier global.

Les anomalies générées par l'IA sont consultables via `GET /api/v1/analyses/{id}/anomalies`, modifiables via `PATCH /api/v1/anomalies/{id}` (`description`) et décidées via `POST /api/v1/anomalies/{id}/decision` (`decision`: `accept` ou `refuse`). Chaque décision passe par Symfony Workflow et conserve son auteur, l'état initial, l'état final et sa date. `GET /api/v1/anomalies/{id}/history` expose cet historique dans la même agence. Une décision déjà finale ne peut pas être remplacée par une seconde décision ; le serveur retourne 409.

Les administrateurs peuvent créer une invitation avec `POST /api/v1/invitations` (`email`, `role` parmi `ROLE_AGENT` et `ROLE_ARTISAN`). Le code reçu par email est accepté avec `POST /api/v1/invitations/accept` (`token`, `password` pour un nouveau compte). Il expire après 24 heures et ne peut être utilisé qu'une fois ; seul son hash est conservé en base. Un artisan déjà inscrit doit être connecté avec le compte invité pour rejoindre une autre agence. Le code n'est jamais retourné dans la réponse API. Le SMTP doit être configuré pour que l'invitation soit effectivement reçue.

```powershell
php bin/console app:demo-data --password="Mot-de-passe-demo-123!"
php bin/console app:database:backup
```

Le jeu démo est interdit en production, n'efface rien et ne duplique pas les comptes s'il est déjà chargé. Il crée les comptes `admin-demo@renovia.test`, `admin-b-demo@renovia.test`, `agent-demo@renovia.test`, `artisan-demo@renovia.test` avec le mot de passe explicitement fourni. Ce sont des comptes de démonstration locaux, jamais des comptes de production.

La sauvegarde utilise le service MySQL du Compose et écrit un fichier dans `var/backups/`, ignoré par Git. Une restauration réelle dans `renovia_restore_test` a été testée : schéma Doctrine synchronisé et tests de persistance réussis. Une sauvegarde contient potentiellement des données personnelles : la conserver dans un emplacement protégé et ne jamais la pousser sur GitHub.

Les clients externes FastAPI et collecte VM4 sont configurables via `AI_BASE_URL`, `AI_ANALYSIS_PATH`, `AI_API_KEY`, `DATASET_COLLECTOR_URL`, `DATASET_COLLECTOR_KEY` dans `.env.local`. Ces paramètres sont volontairement vides tant que les contrats ne sont pas fournis. Le client FastAPI borne les délais, interdit les redirections, propose une clé d'API et un identifiant d'opération ; seul le GET de suivi est réessayé automatiquement. Les formats HTTP testés sont des propositions d'adaptation et doivent être validés avec les équipes avant tout branchement réel. Aucun service externe réel n'a été validé.

La [planification relative REN-9 et REN-10](docs/REN-9-REN-10-planification.md) est une proposition à relire en équipe ; ses estimations ne sont pas des dates de livraison validées.

## Méthode Git

Branche de travail : `feature/REN-99-modele-donnees`. La Pull Request doit viser `develop`. Le socle initial REN-40 est inclus dans cette branche tant que sa PR n'est pas intégrée à `develop` ; contrôler le diff avant la revue. Aucun merge automatique.
