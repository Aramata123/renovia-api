<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiProtectionTest extends WebTestCase
{
    public function testRateLimitReturnsJsonAndRetryAfter(): void
    {
        $client = static::createClient();
        $limiter = static::getContainer()->get('limiter.api')->create('192.0.2.99');
        $limiter->reset();
        try {
            $limiter->consume(120);
            $client->request('GET', '/api/v1/health', server: ['REMOTE_ADDR' => '192.0.2.99']);
            self::assertResponseStatusCodeSame(429);
            self::assertResponseHeaderSame('content-type', 'application/json');
            self::assertGreaterThan(0, (int) $client->getResponse()->headers->get('Retry-After'));
        } finally {
            $limiter->reset();
        }
    }

    public function testJsonResponseDisablesSniffingAndCaching(): void
    {
        static::createClient()->request('GET', '/api/v1/health');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertStringContainsString('no-store', static::getClient()->getResponse()->headers->get('Cache-Control'));
    }

    public function testNonJsonRegistrationIsRejected(): void
    {
        static::createClient()->request('POST', '/api/v1/agencies/register', server: ['CONTENT_TYPE' => 'text/plain'], content: 'name=test');
        self::assertResponseStatusCodeSame(415);
    }
}
