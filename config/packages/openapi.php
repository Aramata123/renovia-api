<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $text = static fn (int $max = 255): array => ['type' => 'string', 'minLength' => 1, 'maxLength' => $max];
    $object = static fn (array $properties, array $required): array => ['type' => 'object', 'additionalProperties' => false, 'properties' => $properties, 'required' => $required];
    $ref = static fn (string $name): array => ['$ref' => '#/components/schemas/'.$name];
    $email = ['type' => 'string', 'format' => 'email', 'maxLength' => 180];
    $password = ['type' => 'string', 'minLength' => 12, 'maxLength' => 72];
    $decimal = ['type' => 'string', 'pattern' => '^\d+(\.\d{1,2})?$'];
    $schemas = [
        'Login' => $object(['email' => $email, 'password' => ['type' => 'string']], ['email', 'password']),
        'Registration' => $object(['name' => $text(), 'email' => $email, 'password' => $password], ['name', 'email', 'password']),
        'Invitation' => $object(['email' => $email, 'role' => ['type' => 'string', 'enum' => ['ROLE_AGENT', 'ROLE_ARTISAN']]], ['email', 'role']),
        'AcceptInvitation' => $object(['token' => ['type' => 'string', 'pattern' => '^[a-f0-9]{64}$'], 'password' => $password], ['token']),
        'Housing' => $object(['reference' => $text(100), 'address' => $text(512), 'type' => $text(100), 'surfaceM2' => $decimal], ['reference']),
        'Case' => $object(['title' => $text(), 'comment' => $text(10000)], ['title']),
        'Description' => $object(['description' => $text(10000)], ['description']),
        'Decision' => $object(['decision' => ['type' => 'string', 'enum' => ['accept', 'refuse']]], ['decision']),
        'Coordinates' => $object(['latitude' => ['type' => 'string', 'description' => 'Latitude décimale, de -90 à 90, au plus 7 décimales.'], 'longitude' => ['type' => 'string', 'description' => 'Longitude décimale, de -180 à 180, au plus 7 décimales.']], ['latitude', 'longitude']),
        'ArtisanProfile' => $object(['name' => $text(), 'trade' => $text(100), 'available' => ['type' => 'boolean'], 'latitude' => ['type' => 'string'], 'longitude' => ['type' => 'string']], ['name', 'trade', 'available', 'latitude', 'longitude']),
        'RepairRequest' => $object(['description' => $text(10000), 'anomalyIds' => ['type' => 'array', 'minItems' => 1, 'maxItems' => 100, 'items' => ['type' => 'integer', 'minimum' => 1]], 'artisanIds' => ['type' => 'array', 'minItems' => 1, 'maxItems' => 50, 'items' => ['type' => 'integer', 'minimum' => 1]]], ['description', 'anomalyIds']),
        'QuoteLine' => $object(['description' => $text(), 'quantity' => $decimal, 'unitPriceExclTax' => $decimal, 'vatRate' => $decimal], ['description', 'quantity', 'unitPriceExclTax', 'vatRate']),
        'Quote' => $object(['currency' => ['type' => 'string', 'pattern' => '^[A-Z]{3}$'], 'lines' => ['type' => 'array', 'minItems' => 1, 'maxItems' => 100, 'items' => $ref('QuoteLine')]], ['currency', 'lines']),
        'InterventionTransition' => $object(['transition' => ['type' => 'string', 'enum' => ['complete', 'review', 'resume']]], ['transition']),
        'Consent' => $object(['consent' => ['type' => 'boolean', 'enum' => [true]]], ['consent']),
        'PhotoUpload' => $object(['file' => ['type' => 'string', 'format' => 'binary', 'description' => 'JPEG, PNG ou WebP ; 8 Mio et 6 mégapixels maximum.']], ['file']),
    ];
    $operations = [
        ['/api/v1/health', 'get', 'Santé de l’API', null, true],
        ['/api/v1/auth/login', 'post', 'Connexion et émission du JWT', 'Login', true],
        ['/api/v1/agencies/register', 'post', 'Inscription d’une agence', 'Registration', true],
        ['/api/v1/artisans/register', 'post', 'Inscription indépendante d’un artisan', 'Registration', true],
        ['/api/v1/invitations', 'post', 'Inviter un agent ou un artisan', 'Invitation', false],
        ['/api/v1/invitations/accept', 'post', 'Accepter une invitation ; connexion requise si compte existant', 'AcceptInvitation', true],
        ['/api/v1/housing', 'post', 'Créer un logement', 'Housing', false],
        ['/api/v1/housing/{id}', 'put', 'Remplacer les informations du logement', 'Housing', false],
        ['/api/v1/housing/{id}/coordinates', 'put', 'Renseigner les coordonnées du logement', 'Coordinates', false],
        ['/api/v1/artisans/me', 'patch', 'Renseigner le profil et la disponibilité de l’artisan', 'ArtisanProfile', false],
        ['/api/v1/housing/{id}/cases', 'post', 'Créer un nouveau dossier actif', 'Case', false],
        ['/api/v1/cases/{id}', 'put', 'Modifier le dossier', 'Case', false],
        ['/api/v1/cases/{id}/photos', 'post', 'Importer et normaliser une photo privée', 'PhotoUpload', false],
        ['/api/v1/anomalies/{id}', 'patch', 'Corriger une anomalie détectée', 'Description', false],
        ['/api/v1/anomalies/{id}/decision', 'post', 'Confirmer ou refuser une anomalie', 'Decision', false],
        ['/api/v1/cases/{id}/requests', 'post', 'Créer une demande pour des anomalies confirmées', 'RepairRequest', false],
        ['/api/v1/recipients/{id}/decision', 'post', 'Répondre à une demande reçue', 'Decision', false],
        ['/api/v1/recipients/{id}/quotes', 'post', 'Déposer un devis', 'Quote', false],
        ['/api/v1/quotes/{id}/decision', 'post', 'Accepter ou refuser le devis dans son agence', 'Decision', false],
        ['/api/v1/interventions/{id}/transition', 'post', 'Terminer, revoir ou reprendre l’intervention', 'InterventionTransition', false],
        ['/api/v1/analyses/{id}/dataset-export', 'post', 'Demander un export avec accord explicite de transfert', 'Consent', false],
    ];
    $paths = [];
    foreach ($operations as [$path, $method, $summary, $body, $public]) {
        $operation = ['summary' => $summary, 'responses' => ['default' => ['description' => 'Réponse JSON ; 400/422 pour une entrée invalide, 401/403 pour un accès refusé, 404 si absent, 409 pour un conflit.']]];
        if ($public) { $operation['security'] = []; }
        if ($body !== null) {
            $type = $body === 'PhotoUpload' ? 'multipart/form-data' : 'application/json';
            $operation['requestBody'] = ['required' => true, 'content' => [$type => ['schema' => $ref($body)]]];
        }
        $paths[$path][$method] = $operation;
    }
    $container->extension('nelmio_api_doc', ['documentation' => [
        'info' => ['title' => 'API Renovia', 'version' => '1.0.0', 'description' => 'API métier de rénovation immobilière. Les contrats IA/VM4 sont proposés et restent à valider avec les équipes.'],
        'security' => [['Bearer' => []]],
        'components' => ['schemas' => $schemas, 'securitySchemes' => ['Bearer' => ['type' => 'http', 'scheme' => 'bearer', 'bearerFormat' => 'JWT']]],
        'paths' => $paths,
    ]]);
};
