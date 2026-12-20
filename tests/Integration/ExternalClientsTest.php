<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Integration\{DatasetCollectorClient, FastApiClient};
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class ExternalClientsTest extends TestCase
{
    public function testAiSubmissionUsesCredentialsAndBoundedTimeouts(): void
    {
        $http = new MockHttpClient(static function (string $method, string $url, array $options): MockResponse {
            self::assertSame('POST', $method);
            self::assertSame('https://ia.example.test/analyses', $url);
            self::assertSame(['X-API-Key: test-key'], $options['normalized_headers']['x-api-key']);
            self::assertSame(['Idempotency-Key: operation-1'], $options['normalized_headers']['idempotency-key']);
            self::assertSame(10.0, $options['timeout']);
            self::assertSame(0, $options['max_redirects']);
            self::assertSame(['caseId' => 1], json_decode($options['body'], true, flags: JSON_THROW_ON_ERROR));
            return new MockResponse('{"jobId":"job-1"}', ['http_code' => 202]);
        });
        $client = new FastApiClient($http, 'https://ia.example.test', '/analyses', 'test-key');
        self::assertSame(['jobId' => 'job-1'], $client->submit(['caseId' => 1], 'operation-1'));
    }

    public function testUnconfiguredAiFailsWithoutNetworkCall(): void
    {
        $http = new MockHttpClient(static function (): never { throw new \RuntimeException('Unexpected network request.'); });
        $this->expectException(ServiceUnavailableHttpException::class);
        (new FastApiClient($http, '', '', ''))->submit([], 'test');
    }

    public function testCollectorDoesNotFollowRedirects(): void
    {
        $http = new MockHttpClient(static function (string $method, string $url, array $options): MockResponse {
            self::assertSame('POST', $method);
            self::assertSame(0, $options['max_redirects']);
            self::assertSame('source-1', json_decode($options['body'], true, flags: JSON_THROW_ON_ERROR)['sourceId']);
            return new MockResponse('', ['http_code' => 204]);
        });
        (new DatasetCollectorClient($http, 'https://dataset.example.test/collect', 'test-key'))->export('source-1', ['correction' => 'accepted']);
    }
}
