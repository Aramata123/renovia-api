<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class DocumentationTest extends WebTestCase
{
    public function testOpenApiDescribesPayloadsAndPublicLogin(): void
    {
        $client = static::createClient(); $client->request('GET', '/api/v1/doc.json');
        self::assertResponseIsSuccessful();
        $spec = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertStringStartsWith('3.', $spec['openapi']);
        self::assertSame([], $spec['paths']['/api/v1/auth/login']['post']['security']);
        self::assertSame('http', $spec['components']['securitySchemes']['Bearer']['type']);
        self::assertArrayHasKey('requestBody', $spec['paths']['/api/v1/recipients/{id}/quotes']['post']);
        self::assertFalse($spec['components']['schemas']['Quote']['additionalProperties']);
        $client->request('GET', '/api/v1/doc'); self::assertResponseIsSuccessful();
        self::assertStringContainsString('swagger', strtolower($client->getResponse()->getContent()));
    }
}
