<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiFoundationTest extends WebTestCase
{
    public function testVersionedHealthAndLegacyCompatibility(): void
    {
        $client = static::createClient();
        foreach (['/api/v1/health', '/api/health'] as $url) {
            $client->request('GET', $url);
            self::assertResponseIsSuccessful();
            self::assertResponseHeaderSame('content-type', 'application/json');
            self::assertTrue(json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['success']);
        }
    }

    public function testApiNotFoundIsJson(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/does-not-exist');
        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('content-type', 'application/json');
        $body = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertFalse($body['success']);
        self::assertSame(404, $body['error']['status']);
        self::assertArrayNotHasKey('trace', $body);
    }

    public function testMethodNotAllowedPreservesAllowHeader(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/v1/health');
        self::assertResponseStatusCodeSame(405);
        self::assertResponseHeaderSame('content-type', 'application/json');
        self::assertStringContainsString('GET', $client->getResponse()->headers->get('Allow'));
    }
}
