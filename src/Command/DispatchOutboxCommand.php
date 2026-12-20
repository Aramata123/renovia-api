<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\OutboxJob;
use App\Message\DeliverOutbox;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(name: 'app:outbox:dispatch', description: 'Publie au plus 100 tâches dues après validation des transactions métier.')]
final class DispatchOutboxCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private MessageBusInterface $bus) { parent::__construct(); }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $jobs = $this->em->getRepository(OutboxJob::class)->createQueryBuilder('j')->where('j.dispatchedAt IS NULL')->andWhere('j.dueAt <= :now')->setParameter('now', new \DateTimeImmutable())->orderBy('j.id', 'ASC')->setMaxResults(100)->getQuery()->getResult();
        foreach ($jobs as $job) {
            $id = $job->getId() ?? throw new \LogicException('Tâche non persistée.');
            $this->bus->dispatch(new DeliverOutbox($id)); $job->markDispatched(); $this->em->flush();
        }
        $output->writeln(count($jobs).' tâche(s) publiée(s).'); return Command::SUCCESS;
    }
}
