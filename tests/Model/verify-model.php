<?php

declare(strict_types=1);

// Run with: php tests/Model/verify-model.php (no database connection required).
require dirname(__DIR__, 2).'/vendor/autoload.php';

use App\Entity\{Agency, AgencyArtisan, Anomaly, Analysis, Artisan, Document, Housing, HousingCase, Intervention, Photo, Quote, QuoteLine, RepairRequest, RequestRecipient, User};
use App\Enum\{DecisionStatus, DocumentKind, InterventionStatus};
use Doctrine\DBAL\Platforms\MySQL84Platform;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Component\Dotenv\Dotenv;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function rejects(callable $operation, string $exception): void
{
    try {
        $operation();
    } catch (Throwable $error) {
        check($error instanceof $exception, 'Exception inattendue : '.$error::class);
        return;
    }
    throw new RuntimeException('Opération invalide acceptée.');
}

function sameQueries(array $actual, array $expected): bool
{
    // Doctrine's metadata discovery order depends on classes already loaded by the tests.
    sort($actual);
    sort($expected);
    return $actual === $expected;
}

$agency = new Agency('Agence test');
$user = new User($agency, 'student@example.test', 'test-hash');
$housing = new Housing($agency, 'TEST-001');
$case = new HousingCase($housing, 'Rénovation', $user);
$otherCase = new HousingCase($housing, 'Autre dossier', $user);
$document = new Document($case, $user, DocumentKind::PHOTO, 'cuisine.jpg', 'test/cuisine.jpg', 'image/jpeg', 512);
$photo = new Photo($document);
check($photo->getDocument()->getHousingCase()->getHousing()->getAgency() === $agency, 'Rattachement agence incorrect.');
$foreignUser = new User(new Agency('Autre agence'), 'other@example.test', 'test-hash');
rejects(fn () => new Document($case, $foreignUser, DocumentKind::PHOTO, 'a.jpg', 'test/foreign.jpg', 'image/jpeg', 1), DomainException::class);
$analysis = new Analysis($case, new DateTimeImmutable());
$anomaly = new Anomaly($analysis, 'Humidité détectée');
check($anomaly->getAnalysis()->getHousingCase() === $case, 'Rattachement anomalie incorrect.');
foreach (['ROLE_AGENCY_ADMIN', 'ROLE_AGENT', 'ROLE_ARTISAN'] as $role) {
    check((new User($agency, 'role@example.test', 'test-hash', [$role]))->getRoles() === [$role], 'Rôle Jira refusé.');
}
rejects(fn () => new Photo(new Document($case, $user, DocumentKind::INVENTORY, 'edl.pdf', 'test/edl.pdf', 'application/pdf', 10)), InvalidArgumentException::class);
rejects(fn () => new Document($case, $user, DocumentKind::PHOTO, 'a.jpg', 'test/a.jpg', 'image/jpeg', -1), InvalidArgumentException::class);
rejects(fn () => new User($agency, 'student@example.test', 'test-hash', ['ROLE_MODERATOR']), InvalidArgumentException::class);

$artisanUser = new User(null, 'artisan@example.test', 'test-hash', ['ROLE_ARTISAN']);
$artisan = new Artisan($artisanUser, 'Artisan indépendant');
check($artisan->isSelfRegistered(), 'Origine artisan incorrecte.');
$otherAgency = new Agency('Deuxième agence');
$partner = new AgencyArtisan($agency, $artisan, true);
$otherPartner = new AgencyArtisan($otherAgency, $artisan, true);
check($partner->getArtisan() === $otherPartner->getArtisan(), 'Un artisan doit pouvoir être lié à plusieurs agences.');
$agencyArtisan = new Artisan(new User(null, 'partner@example.test', 'test-hash', ['ROLE_ARTISAN']), 'Partenaire', $agency);
check(!$agencyArtisan->isSelfRegistered() && $agencyArtisan->getCreatedByAgency() === $agency, 'Agence d’origine perdue.');
rejects(fn () => new Artisan($user, 'Compte non artisan'), DomainException::class);
rejects(fn () => new User(null, 'agent@example.test', 'test-hash'), InvalidArgumentException::class);
rejects(fn () => new HousingCase($housing, 'Dossier étranger', $foreignUser), DomainException::class);
$request = new RepairRequest($case, $user, 'Réparer la fuite');
$request->addAnomaly($anomaly);
$request->addAnomaly($anomaly);
check(count($request->getAnomalies()) === 1, 'Anomalie dupliquée.');
rejects(fn () => $request->addAnomaly(new Anomaly(new Analysis($otherCase, new DateTimeImmutable()), 'Autre dossier')), DomainException::class);
rejects(fn () => new RepairRequest($case, $foreignUser, 'Interdit'), DomainException::class);
$recipient = new RequestRecipient($request, $artisan);
$quote = new Quote($recipient, 'EUR');
$line = new QuoteLine($quote, 'Réparation', '2.00', '45.50', '20.00');
check($line->getUnitPriceExclTax() === '45.50', 'Le prix doit conserver sa précision décimale.');
rejects(fn () => new QuoteLine($quote, 'Invalide', '0', '10.00', '20'), InvalidArgumentException::class);
rejects(fn () => new QuoteLine($quote, 'Invalide', '1', '10.001', '20'), InvalidArgumentException::class);
rejects(fn () => new QuoteLine($quote, 'Invalide', '123456789', '1', '20'), InvalidArgumentException::class);
rejects(fn () => new QuoteLine($quote, 'Invalide', '1', '1', '100.01'), InvalidArgumentException::class);
rejects(fn () => new Quote($recipient, 'euros'), InvalidArgumentException::class);
check($request->getStatus() === DecisionStatus::PENDING && $recipient->getStatus() === DecisionStatus::PENDING && $quote->getStatus() === DecisionStatus::PENDING, 'Statut initial incorrect.');
check((new Intervention($quote))->getStatus() === InterventionStatus::IN_PROGRESS, 'Statut intervention incorrect.');
rejects(fn () => $case->close($case->getCreatedAt()->modify('-1 second')), DomainException::class);
$case->close(new DateTimeImmutable());
check($case->getClosedAt() !== null, 'Clôture non conservée.');
rejects(fn () => $case->close(new DateTimeImmutable()), DomainException::class);

(new Dotenv())->bootEnv(dirname(__DIR__, 2).'/.env');
$kernel = new App\Kernel('test', true);
$kernel->boot();
try {
    $manager = $kernel->getContainer()->get('doctrine')->getManager();
    $metadata = $manager->getMetadataFactory()->getAllMetadata();
    check(count($metadata) >= 16, 'Entités du socle manquantes.');
    $schema = (new SchemaTool($manager))->getSchemaFromMetadata($metadata);
    $sql = $schema->toSql(new MySQL84Platform());
    check(count($schema->getTables()) >= 17, 'Tables métier ou liaison manquantes.');
    check($schema->getTable('housing')->hasIndex('uniq_housing_agency_reference'), 'Unicité par agence absente.');
    check(count($sql) > 0, 'Schéma SQL vide.');
    check($schema->getTable('housing_case')->hasIndex('uniq_active_case_per_housing'), 'Contrainte dossier actif absente.');
    check(str_contains(implode("\n", $sql), 'GENERATED ALWAYS AS'), 'Colonne de protection du dossier actif absente.');
    check($schema->getTable('request_recipient')->hasIndex('uniq_accepted_recipient_per_request'), 'Protection contre deux acceptations absente.');
    require dirname(__DIR__, 2).'/migrations/Version20261220000000.php';
    // The initial migration predates REN-96's account activation column.
    $initialSchema = clone $schema;
    $initialSchema->getTable('app_user')->dropColumn('active');
    if ($initialSchema->hasTable('invitation')) { $initialSchema->dropTable('invitation'); }
    if ($initialSchema->hasTable('workflow_history')) { $initialSchema->dropTable('workflow_history'); }
    if ($initialSchema->hasTable('outbox_job')) { $initialSchema->dropTable('outbox_job'); }
    $initialSchema->getTable('analysis')->dropColumn('remote_job_id');
    $initialSchema->getTable('analysis')->dropColumn('last_error');
    $initialSchema->getTable('anomaly')->dropColumn('validation_status');
    foreach (['housing', 'artisan'] as $table) {
        $initialSchema->getTable($table)->dropColumn('latitude');
        $initialSchema->getTable($table)->dropColumn('longitude');
    }
    $migration = new DoctrineMigrations\Version20261220000000($manager->getConnection(), new Psr\Log\NullLogger());
    $migration->up(new Doctrine\DBAL\Schema\Schema());
    check(sameQueries(array_map(static fn ($query) => $query->getStatement(), $migration->getSql()), $initialSchema->toSql(new MySQL84Platform())), 'La migration initiale ne correspond plus au modèle initial.');
    $rollback = new DoctrineMigrations\Version20261220000000($manager->getConnection(), new Psr\Log\NullLogger());
    $rollback->down(new Doctrine\DBAL\Schema\Schema());
    check(sameQueries(array_map(static fn ($query) => $query->getStatement(), $rollback->getSql()), $initialSchema->toDropSql(new MySQL84Platform())), 'Rollback différent du schéma attendu.');
    echo 'OK : règles métier, '.count($metadata).' entités et '.count($schema->getTables())." tables MySQL (hors connexion).\n";
} finally {
    $kernel->shutdown();
}
