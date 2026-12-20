<?php

declare(strict_types=1);

namespace App\Command;

use App\Message\QueueProbe;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(name: 'app:queue:probe', description: 'Envoie une sonde au transport Redis, sans email ni appel externe.')]
final class QueueProbeCommand extends Command
{
    public function __construct(private MessageBusInterface $bus) { parent::__construct(); }
    protected function configure(): void { $this->addOption('id', null, InputOption::VALUE_REQUIRED); }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $id = $input->getOption('id') ?? bin2hex(random_bytes(16));
        if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/D', $id)) { return Command::INVALID; }
        $this->bus->dispatch(new QueueProbe($id)); $output->writeln('Sonde envoyée : '.$id); return Command::SUCCESS;
    }
}
