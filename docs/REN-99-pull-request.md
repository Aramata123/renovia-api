# REN-99 Modèle multi-agences et migration initiale MySQL

Base cible : develop. Description préparée pour la Pull Request.

L'API représente désormais les agences, les comptes et profils artisans, leurs partenariats, les logements et dossiers, les documents et analyses, les anomalies, les demandes, destinataires, devis, lignes et interventions. Le modèle reprend les règles de l'équipe et les tickets Jira actuels.

Un logement conserve plusieurs dossiers historiques mais un seul dossier actif, protégé par une colonne calculée et un index unique. Un second index empêche deux destinataires d'accepter la même demande. Un artisan peut être référencé par plusieurs agences ; son agence d'origine reste distincte des partenariats.

Les demandes et devis définissent les états en attente/accepté/refusé ; les interventions définissent en cours/à revoir/terminé. Les transitions et endpoints restent dans les tickets fonctionnels dédiés. Les montants sont décimaux.

MySQL 26.10.0.1 est fixé dans Compose et l'exemple de connexion. DoctrineMigrationsBundle est installé et une migration initiale pour base vide est préparée. Les dépendances Symfony ont reçu les correctifs 7.4 disponibles après détection d'alertes Composer ; l'installation finale ne signale plus d'avis de vulnérabilité.

Validation réussie : règles métier, métadonnées Doctrine, génération SQL, correspondance migration/rollback avec le modèle, lint PHP/YAML/conteneur et configuration Compose. Sur MySQL 26.10.0.1 dans `renovia_test`, migration, rollback, réexécution et synchronisation du schéma réussis. Persistance des enums/décimaux, partenariat avec plusieurs agences, refus de deux dossiers actifs et refus de deux acceptations vérifiés. GET `/api/health` retourne 200 JSON, POST retourne 405. Le README documente l'installation, le travail réalisé et les tests.

Les tests MySQL annulent leurs fixtures en fin d'exécution. Ils vérifient les contraintes SQL mais ne simulent pas encore deux requêtes HTTP concurrentes.

La priorité aux artisans partenaires et le classement proximité/disponibilité sont documentés pour REN-105. Le filtre multi-agences et les permissions relèvent de REN-97/REN-96. Le schéma seul ne fournit pas ces contrôles d'accès.

Vérifier l'intégration du socle initial REN-40 à develop et son rattachement à REN-95 avant publication. Voir `docs/REN-99-modele-donnees.md` pour les choix, commandes et limites.

Message proposé : `REN-99: modéliser le parcours multi-agences et préparer la migration MySQL`.
