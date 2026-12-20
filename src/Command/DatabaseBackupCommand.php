<?php

declare(strict_types=1);

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Process\Process;

#[AsCommand(name: 'app:database:backup', description: 'Sauvegarde le MySQL Docker local dans var/backups, sans afficher ses données.')]
final class DatabaseBackupCommand extends Command
{
    public function __construct(#[Autowire('%kernel.project_dir%')] private string $projectDir)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $directory = $this->projectDir.'/var/backups';
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new \RuntimeException('Impossible de créer le répertoire de sauvegarde.');
        }
        $path = $directory.'/renovia-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sql';
        $stream = fopen($path, 'xb');
        if ($stream === false) {
            throw new \RuntimeException('Impossible de créer la sauvegarde.');
        }
        // Symfony Process preserves argument boundaries on Windows; credentials stay in the container environment.
        $process = new Process(['docker', 'compose', 'exec', '-T', 'database', 'sh', '-c', 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump --single-transaction --no-tablespaces --set-gtid-purged=OFF -u "$MYSQL_USER" "$MYSQL_DATABASE"'], $this->projectDir);
        $process->setTimeout(120);
        try {
            $code = $process->run(static function (string $type, string $buffer) use ($stream): void {
                if ($type === Process::OUT && fwrite($stream, $buffer) === false) {
                    throw new \RuntimeException('Écriture de la sauvegarde impossible.');
                }
            });
        } finally {
            fclose($stream);
        }
        if ($code !== 0 || filesize($path) === 0) {
            unlink($path);
            $output->writeln('<error>Sauvegarde échouée. Vérifier Docker et le serveur local.</error>');
            return Command::FAILURE;
        }
        chmod($path, 0600);
        $output->writeln('Sauvegarde créée : '.$path);
        return Command::SUCCESS;
    }
}
