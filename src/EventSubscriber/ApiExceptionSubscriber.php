<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/** Stable JSON error responses; internal exceptions never expose secrets or SQL. */
final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['onException', -64]];
    }

    public function onException(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();
        $status = $exception instanceof \Doctrine\DBAL\Exception\ConstraintViolationException ? 409
            : ($exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500);
        $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];
        $message = match ($status) {
            400 => 'Requête invalide.',
            401 => 'Authentification requise.',
            403 => 'Accès interdit.',
            404 => 'Ressource introuvable.',
            405 => 'Méthode non autorisée.',
            409 => 'Conflit avec les données existantes.',
            413 => 'Fichier ou requête trop volumineux.',
            415 => 'Type de contenu non pris en charge.',
            422 => 'Données invalides.',
            429 => 'Trop de requêtes.',
            503 => 'Service externe indisponible ou non configuré.',
            default => $status >= 500 ? 'Erreur interne du serveur.' : 'La requête a échoué.',
        };

        if ($status >= 500) {
            $this->logger->error('API request failed', ['exception_class' => $exception::class, 'status' => $status]);
        }
        $event->setResponse(new JsonResponse(['success' => false, 'error' => ['status' => $status, 'message' => $message]], $status, $headers));
    }
}
