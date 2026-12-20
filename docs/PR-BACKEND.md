# Backend Renovia — parcours métier, sécurité et traitements asynchrones

## Résultat

L'API Symfony représente et expose le parcours des agences et artisans : comptes et invitations, logements/dossiers, photos privées et miniatures, anomalies, demandes d'intervention, devis et interventions. Les données de chaque agence sont isolées ; les artisans n'accèdent qu'aux demandes qui leur sont adressées.

Un logement possède un seul dossier actif et conserve ses dossiers historiques. Une demande ne peut être attribuée qu'à un artisan ; les décisions utilisent des transactions/verrous et des contraintes SQL. Les devis utilisent des calculs décimaux exacts. Symfony Workflow conserve l'historique des décisions et des interventions.

Messenger, un worker Docker Redis et une outbox gèrent les tâches et notifications. Swagger documente les routes et leurs entrées. Le README donne l'installation, les commandes, les limites et le suivi par ticket.

## Vérifications

- 26 tests PHPUnit / 137 assertions ; scripts du modèle et de persistance réussis.
- PHPStan niveau 5, lint du conteneur/YAML, validation et audit Composer réussis.
- Huit migrations sur une base MySQL vide, rollback complet, réinstallation et synchronisation du schéma vérifiés.
- Sauvegarde/restauration MySQL testée sur une base distincte.
- Message Redis réellement consommé et email asynchrone capturé dans Mailpit local.
- Clients IA/VM4 testés avec des réponses simulées ; traitement des résultats invalides et non-duplication vérifiés.

## Limites de validation

Les équipes n'ont pas encore fourni les contrats et adresses réels FastAPI/VM4 ni le SMTP d'équipe. Les protocoles d'adaptation et d'idempotence doivent être validés avant leur branchement réel ; les connecteurs non configurés retournent 503. Le matching automatique par métier attend la catégorisation IA. Les plannings sont des propositions relatives dont les dates restent à valider. La concurrence est protégée par verrous/index, mais les tests ne lancent pas encore deux requêtes HTTP simultanées.

## Revue et dépendances

Ce brouillon regroupe les branches successives du lot Diallo Aramata, y compris le socle initial REN-40 non encore fusionné à develop. Il ne contient pas les composants frontend, IA ou entrepôt des collègues. Les clés JWT, secrets locaux, images, journaux et sauvegardes ne sont pas inclus. Aucune fusion n'est demandée automatiquement.
