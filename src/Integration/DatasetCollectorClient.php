<?php

declare(strict_types=1);

namespace App\Integration;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Proposed HTTP adapter to VM4. Pseudonymized images may still contain personal information. */
final class DatasetCollectorClient
{
    public function isConfigured(): bool { return $this->url !== '' && $this->key !== ''; }
    public function __construct(
        private HttpClientInterface $http,
        #[Autowire('%env(DATASET_COLLECTOR_URL)%')] private string $url,
        #[Autowire('%env(DATASET_COLLECTOR_KEY)%')] private string $key,
    ) {
    }

    public function export(string $sourceId, array $dataset): void
    {
        if ($this->url === '' || $this->key === '') {
            throw new ServiceUnavailableHttpException(null, 'Collecte VM4 non configurée.');
        }
        if (!preg_match('#^https?://#D', $this->url)) {
            throw new \LogicException('Adresse de collecte invalide.');
        }
        $response = $this->http->request('POST', $this->url, [
            'headers' => ['X-API-Key' => $this->key, 'Idempotency-Key' => $sourceId],
            'json' => ['sourceId' => $sourceId, 'data' => $dataset],
            'timeout' => 10,
            'max_duration' => 30,
            'max_redirects' => 0,
        ]);
        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new \RuntimeException('La collecte VM4 a refusé les données.');
        }
    }
}
