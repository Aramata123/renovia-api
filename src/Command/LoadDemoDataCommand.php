<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\{AgencyArtisan, Artisan, Housing, HousingCase, User};
use App\Service\AccountService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:demo-data', description: 'Ajoute un jeu de démonstration local sans effacer les données existantes.')]
final class LoadDemoDataCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private AccountService $accounts, #[Autowire('%kernel.environment%')] private string $environment)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('password', null, InputOption::VALUE_REQUIRED, 'Mot de passe des comptes de démonstration (12 à 72 caractères).');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!in_array($this->environment, ['dev', 'test'], true)) {
            $output->writeln('<error>Jeu de démonstration interdit hors dev/test.</error>');
            return Command::FAILURE;
        }
        $password = $input->getOption('password');
        if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
            $output->writeln('<error>Fournir --password avec 12 à 72 caractères.</error>');
            return Command::INVALID;
        }
        if ($this->em->getRepository(User::class)->findOneBy(['email' => 'admin-demo@renovia.test']) !== null) {
            $output->writeln('Jeu déjà chargé : aucune donnée modifiée.');
            return Command::SUCCESS;
        }
        $this->em->wrapInTransaction(function () use ($password): void {
            $first = $this->accounts->registerAgency('Agence démonstration A', 'admin-demo@renovia.test', $password);
            $second = $this->accounts->registerAgency('Agence démonstration B', 'admin-b-demo@renovia.test', $password);
            $artisanUser = $this->accounts->registerArtisan('Artisan indépendant démo', 'artisan-demo@renovia.test', $password);
            $artisan = $this->em->getRepository(Artisan::class)->findOneBy(['user' => $artisanUser]) ?? throw new \LogicException('Profil artisan absent.');
            $agencyA = $first->getAgency() ?? throw new \LogicException('Agence absente.');
            $agencyB = $second->getAgency() ?? throw new \LogicException('Agence absente.');
            $housing = new Housing($agencyA, 'DEMO-A-001', 'Adresse fictive de démonstration', 'Appartement', '55.50');
            $this->em->persist($housing);
            $this->em->persist(new HousingCase($housing, 'Dossier de démonstration', $first));
            $this->em->persist(new AgencyArtisan($agencyA, $artisan, true));
            $this->em->persist(new AgencyArtisan($agencyB, $artisan, true));
            $this->accounts->createUser($agencyA, 'agent-demo@renovia.test', $password, ['ROLE_AGENT']);
        });
        $output->writeln('Jeu chargé : deux agences, deux administrateurs, un agent, un artisan partenaire des deux agences et un dossier.');
        return Command::SUCCESS;
    }
}
