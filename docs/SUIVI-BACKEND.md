# Suivi du lot Diallo Aramata

Périmètre relu dans Jira : REN-9, REN-10 et REN-95 à REN-114. Les autres lots frontend, IA et entrepôt appartiennent aux autres membres. L'objectif demandé est désormais de réaliser l'ensemble de ce lot, en conservant une progression et une validation par ticket.

| Ticket | Livrable attendu | État vérifié |
| --- | --- | --- |
| REN-9 | Gantt | Proposition relative préparée dans REN-9-REN-10-planification.md ; estimations à valider avec l'équipe |
| REN-10 | PERT | Réseau de dépendances préparé ; pas de chemin critique officiel sans durées validées |
| REN-95 | Symfony, environnements, version API | Socle v1 et compatibilité health, erreurs JSON testés ; non publiés |
| REN-96 | JWT, rôles, voters | Connexion JWT, profil, compte actif, voters implémentés ; tests JWT valide/invalide et désactivation réussis ; non publiés |
| REN-97 | Isolation multi-agences | Filtre serveur et voters présents ; isolation logement testée ; accès artisan aux demandes à compléter avec REN-105 |
| REN-98 | Validation, rate limiting, logs, CORS | Contrôles JSON/champs, limites API/login, logs et CORS implémentés ; HTTP 429/Retry-After, type de contenu et en-têtes testés ; revue de sécurité transversale à poursuivre |
| REN-99 | Modèle MySQL et migrations | Implémenté et testé sur MySQL, commit af2f755 publié |
| REN-100 | Fixtures, index, sauvegardes | Jeu démo idempotent testé, index d'unicité et clés étrangères présents ; sauvegarde réelle créée et restauration testée avec synchronisation Doctrine et tests de persistance |
| REN-101 | Agences, utilisateurs, invitations | Inscription agence/artisan, comptes, invitations expirantes à usage unique, création d'agents et rattachement d'artisans implémentés ; acceptation et rejet du réemploi testés ; livraison réelle des emails dépend du SMTP |
| REN-102 | Logements et dossiers | Endpoints CRUD et clôture présents ; parcours création/modification/historique/isolation testé ; couverture des suppressions à compléter |
| REN-103 | Photos, stockage, miniatures | Upload privé et lecture protégée, contrôle MIME/taille/pixels, normalisation JPEG et miniature ; parcours HTTP et rejet de faux JPEG testés ; liste des photos par dossier et métadonnées de pièces à compléter |
| REN-104 | Gestion des anomalies | Liste, modification et décisions acceptation/refus implémentées ; décisions finales protégées, historique consultable ; parcours HTTP testé |
| REN-105 | Demandes et artisans | Sélection partenaires puis indépendants disponibles proches, profil/coordonnées, demandes et boîte artisan, décisions avec verrou et attribution unique ; test HTTP autorisations et seconde acceptation refusée |
| REN-106 | Devis | Dépôt, consultation, calcul décimal, acceptation/refus et génération d'intervention ; parcours HTTP et restrictions testés |
| REN-107 | Interventions | Liste, détail, clôture, demande de révision et reprise ; parcours complet testé |
| REN-108 | Workflows et historique | Machines Symfony pour anomalies/demandes/devis/interventions, transitions verrouillées et historique par ressource ; tests de transitions et droits |
| REN-109 | Messenger et worker | À développer |
| REN-110 | Client FastAPI | Client configurable et tests simulés présents (clé, délais, GET avec retries, POST sans retry aveugle) ; contrat réel et service non fournis |
| REN-111 | Résultats IA et statut | À développer |
| REN-112 | Export images et corrections MongoDB | Adaptateur HTTP de collecte proposé et testé avec simulation ; protocole VM4, transfert des images et pipeline réel à compléter après contrat |
| REN-113 | Emails asynchrones | À développer |
| REN-114 | OpenAPI, PHPUnit, analyse statique | PHPUnit : 19 tests / 80 assertions réussis ; PHPStan niveau 5 sans erreurs ; export OpenAPI opérationnel, schémas détaillés à compléter au fil des endpoints |

Les détails de sélection des artisans, l'origine des profils, le dossier actif unique et les statuts confirmés sont décrits dans `REN-99-modele-donnees.md`. Aucun ticket ne doit être déclaré terminé uniquement parce que son entité existe. Les intégrations externes doivent être testées avec des doublures puis avec les services réels ; les doublures ne constituent pas une intégration réelle réussie.
