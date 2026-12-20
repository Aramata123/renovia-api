<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

final class ApiRequestSubscriber implements EventSubscriberInterface
{
    public function __construct(
        #[Autowire(service: 'limiter.api')] private RateLimiterFactoryInterface $limiter,
        private LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 20], KernelEvents::RESPONSE => ['onResponse', 0]];
    }

    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }
        $request->attributes->set('_request_id', bin2hex(random_bytes(16)));
        if ($request->getMethod() !== 'OPTIONS') {
            $limit = $this->limiter->create($request->getClientIp() ?? 'unknown')->consume();
            if (!$limit->isAccepted()) {
                throw new TooManyRequestsHttpException(max(1, $limit->getRetryAfter()->getTimestamp() - time()));
            }
        }
        if ((int) $request->headers->get('Content-Length', '0') > 20 * 1024 * 1024) {
            throw new HttpException(413);
        }
        if (in_array($request->getMethod(), ['POST', 'PUT', 'PATCH'], true) && $request->getContent() !== '') {
            $contentType = $request->headers->get('Content-Type', '');
            if (str_starts_with($contentType, 'application/json')) {
                try {
                    $value = json_decode($request->getContent(), false, 32, JSON_THROW_ON_ERROR);
                    if (!$value instanceof \stdClass) {
                        throw new \JsonException('JSON object required.');
                    }
                } catch (\JsonException $error) {
                    throw new BadRequestHttpException('JSON invalide.', $error);
                }
            } elseif (!str_starts_with($contentType, 'multipart/form-data')) {
                throw new UnsupportedMediaTypeHttpException();
            }
        }
    }

    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }
        $response = $event->getResponse();
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Cache-Control', 'no-store');
        $response->headers->set('X-Request-ID', (string) $request->attributes->get('_request_id', ''));
        $this->logger->info('API response', ['request_id' => $request->attributes->get('_request_id'), 'route' => $request->attributes->get('_route'), 'method' => $request->getMethod(), 'status' => $response->getStatusCode()]);
    }
}
