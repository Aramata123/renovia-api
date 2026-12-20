# Suivi du lot Diallo Aramata

Périmètre du tableau Jira 100 : REN-9, REN-10 et REN-95 à REN-114. Ce suivi décrit le code livré et ses vérifications ; il ne modifie pas les statuts Jira et ne remplace pas la recette de l'équipe. Les lots frontend, IA et entrepôt restent à leurs responsables.

| Ticket | Implémentation et vérification | Validation externe restante |
| --- | --- | --- |
| REN-9 | Gantt relatif proposé dans REN-9-REN-10-planification.md | Dates et estimations à valider en équipe |
| REN-10 | Réseau de dépendances PERT préparé | Pas de chemin critique officiel sans durées validées |
| REN-95 | Symfony, environnements, API v1, compatibilité health et erreurs JSON ; tests HTTP | Revue de déploiement |
| REN-96 | JWT, rôles, voters et comptes actifs ; tests jetons invalides/expirés, mot de passe erroné et désactivation | Clés et domaine de production |
| REN-97 | Filtre d'agence, accès limité des artisans à leurs demandes ; tests d'accès croisés | Revue des droits avec l'équipe |
| REN-98 | Validation JSON/champs, limites de débit, logs de métadonnées, CORS et en-têtes ; tests 429/Retry-After et MIME | Configuration d'origine/proxy du déploiement |
| REN-99 | Modèle relationnel et migrations ; installation depuis zéro, rollback complet et réinstallation MySQL vérifiés | Relecture du modèle avec l'équipe |
| REN-100 | Jeu démo idempotent, index et sauvegarde ; restauration réelle validée | Politique de sauvegarde/conservation du déploiement |
| REN-101 | Inscription agence/artisan, comptes, désactivation, invitations expirantes à usage unique et rattachement multi-agences ; acceptation/réemploi testés | SMTP d'équipe ; invitations actuelles capturables dans Mailpit local |
| REN-102 | CRUD logements/dossiers, historique et clôture ; parcours HTTP testé | Recette frontend |
| REN-103 | Upload privé, MIME/taille/pixels, JPEG/miniatures, listes et accès contextualisé artisan ; tests d'image et parcours HTTP | Validation de l'organisation par pièces avec le frontend |
| REN-104 | Liste/modification/confirmation/refus des anomalies ; états finaux protégés et historique ; test HTTP | Contrat des anomalies du service IA |
| REN-105 | Priorité partenaires agréés disponibles, repli indépendant par distance, profils/coordonnées/zones, demandes et boîte artisan ; attribution verrouillée ; tests d'autorisation et d'ordre de sélection | Catégorisation métier IA pour le matching métier automatique ; limites techniques à ajuster aux essais |
| REN-106 | Dépôt, consultation et décisions des devis, calcul décimal et intervention à l'acceptation ; test du parcours et droits | Recette métier des montants et de l'arrondi par ligne |
| REN-107 | Liste/détail, clôture, révision et reprise des interventions ; parcours complet testé | Recette frontend |
| REN-108 | Symfony Workflow pour anomalies/demandes/devis/interventions, transitions verrouillées, historique de ressource | Revue du workflow avec l'équipe |
| REN-109 | Worker Docker PHP/Redis, outbox, retries/file des erreurs et transport Doctrine local ; message Redis réellement consommé | Configuration et supervision de production |
| REN-110 | Client configurable, clé, délais, GET avec retries et POST sans retry aveugle ; tests simulés | Adresse, chemin, en-têtes et contrat d'idempotence FastAPI réels |
| REN-111 | Analyse asynchrone, états/référence distante, suivi borné, synthèse/version et anomalies ; tests résultat valide/invalide et non-duplication | Test avec les vrais résultats IA |
| REN-112 | Export volontaire de photos normalisées et corrections vers un collecteur configurable ; client testé avec simulation | Protocole HTTP proposé à confirmer, VM4 et règles de réutilisation/conservation |
| REN-113 | Modèles texte, outbox transactionnelle et notifications demande/devis ; test de non-réémission et email réellement capturé dans Mailpit | SMTP et expéditeur réels de l'équipe |
| REN-114 | Swagger/OpenAPI, schémas de requête, PHPUnit et PHPStan ; 26 tests / 137 assertions, audit Composer sans avis | Recette des intégrations externes |

Les simulations ne prouvent pas l'interopérabilité avec les services des collègues. Les connecteurs non configurés retournent 503 pour les demandes d'analyse/export. Aucun serveur FastAPI, MongoDB ni frontend n'a été développé à la place des autres membres.

Les branches sont dépendantes : chaque étape repose sur les précédentes, sans fusion dans develop. Les messages de commit indiquent les tickets couverts. Le socle initial REN-40 reste inclus tant que sa PR n'est pas intégrée. La branche de regroupement et la PR globale servent à la revue du lot complet.
