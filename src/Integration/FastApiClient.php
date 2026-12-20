<?php

declare(strict_types=1);

namespace App\Integration;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpClient\RetryableHttpClient;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Wire format is a proposed adapter contract until validated with the IA team. */
final class FastApiClient
{
    public function isConfigured(): bool { return $this->baseUrl !== '' && $this->analysisPath !== '' && $this->apiKey !== ''; }
    public function __construct(
        private HttpClientInterface $http,
        #[Autowire('%env(AI_BASE_URL)%')] private string $baseUrl,
        #[Autowire('%env(AI_ANALYSIS_PATH)%')] private string $analysisPath,
        #[Autowire('%env(AI_API_KEY)%')] private string $apiKey,
    ) {
    }

    public function submit(array $payload, string $operationId): array
    {
        $url = $this->endpoint($this->analysisPath);
        // POST is not retried until the remote service's idempotency contract is confirmed.
        $response = $this->http->request('POST', $url, $this->options() + ['headers' => ['X-API-Key' => $this->apiKey, 'Idempotency-Key' => $operationId], 'json' => $payload]);
        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new \RuntimeException('Le service IA a refusé la soumission.');
        }
        return $response->toArray();
    }

    public function result(string $jobId): array
    {
        $url = $this->endpoint(rtrim($this->analysisPath, '/').'/'.rawurlencode($jobId));
        $response = (new RetryableHttpClient($this->http))->request('GET', $url, $this->options() + ['headers' => ['X-API-Key' => $this->apiKey]]);
        return $response->toArray();
    }

    private function endpoint(string $path): string
    {
        if ($this->baseUrl === '' || $this->analysisPath === '' || $this->apiKey === '') {
            throw new ServiceUnavailableHttpException(null, 'Le connecteur IA n’est pas encore configuré.');
        }
        if (!preg_match('#^https?://#D', $this->baseUrl) || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
            throw new \LogicException('Configuration du connecteur IA invalide.');
        }
        return rtrim($this->baseUrl, '/').$path;
    }

    private function options(): array
    {
        return ['timeout' => 10, 'max_duration' => 30, 'max_redirects' => 0];
    }
}
