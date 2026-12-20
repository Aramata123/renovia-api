<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\QueueProbe;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class QueueProbeHandler
{
    public function __construct(#[Autowire('%kernel.project_dir%/var/queue-probes')] private string $directory) {}
    public function __invoke(QueueProbe $probe): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $probe->id)) { throw new \InvalidArgumentException('Identifiant de sonde invalide.'); }
        if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true) && !is_dir($this->directory)) { throw new \RuntimeException('Répertoire de sonde inaccessible.'); }
        file_put_contents($this->directory.'/'.$probe->id.'.done', 'consumed');
    }
}
