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

Ces entités préparent les futurs endpoints. JWT, voters, filtre multi-agences, algorithme de proximité/disponibilité, traitements IA, transitions Workflow et emails restent dans leurs tickets dédiés. La présence d'un champ de statut ne signifie pas que son workflow est déjà implémenté.

Voir [le modèle et ses règles](docs/REN-99-modele-donnees.md) et [le brouillon de PR](docs/REN-99-pull-request.md).

## Installation locale sous PowerShell

```powershell
composer install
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

Le script `verify-health.php` vérifie le passage par le noyau HTTP Symfony : GET retourne 200 avec un JSON de succès, POST retourne 405. Le chemin du test historique `HealthControllerTest.php` a été corrigé vers `/api/health` ; son exécution via PHPUnit exige encore l'installation et la configuration de la suite de REN-114.

## Résultats des tests réalisés

Vérifications effectuées sur MySQL 26.10.0.1 dans une base locale dédiée `renovia_test` :

- Migration initiale exécutée, rollback exécuté sur la base de test, puis migration réexécutée avec succès.
- Métadonnées Doctrine valides et schéma réel synchronisé avec les 16 entités / 17 tables métier et de liaison.
- Persistance et relecture des enums et montants décimaux validées.
- Référencement du même artisan dans deux agences validé.
- Second dossier actif pour un logement refusé par MySQL ; nouveau dossier autorisé après clôture du précédent.
- Seconde acceptation de la même demande refusée par MySQL.
- Tests métier hors connexion et endpoint de santé réussis ; lint PHP, YAML, conteneur, Composer et Compose vérifiés.

Les données créées par `verify-mysql.php` sont annulées après chaque exécution. Le test vérifie les contraintes d'unicité mais ne simule pas encore deux requêtes HTTP concurrentes. JWT, isolation par filtre, décisions des demandes/devis et workflows complets restent à développer et tester dans leurs tickets.

## Méthode Git

Branche de travail : `feature/REN-99-modele-donnees`. La Pull Request doit viser `develop`. Le socle initial REN-40 est inclus dans cette branche tant que sa PR n'est pas intégrée à `develop` ; contrôler le diff avant la revue. Aucun merge automatique.
