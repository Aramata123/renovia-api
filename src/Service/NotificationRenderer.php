<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\Mime\Email;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class NotificationRenderer
{
    public function __construct(#[Autowire('%env(MAILER_FROM)%')] private string $from) {}
    public function render(string $kind, array $payload): Email
    {
        $title = match ($kind) { 'email.new_request' => 'Nouvelle demande d’intervention', 'email.quote_received' => 'Un devis a été reçu', 'email.quote_accepted' => 'Votre devis a été accepté', 'email.quote_refused' => 'Votre devis a été refusé', default => throw new \InvalidArgumentException('Modèle email inconnu.') };
        $context = $payload['context'] ?? [];
        return (new Email())->from($this->from)->to($payload['recipient'])->subject('Renovia — '.$title)->text($title.".\nConnectez-vous à Renovia pour consulter le détail.\nRéférence : ".(string) ($context['reference'] ?? ''));
    }
}
