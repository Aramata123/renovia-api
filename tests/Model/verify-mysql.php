<?php

declare(strict_types=1);

// Requires a migrated test database; all fixture writes are rolled back.
require dirname(__DIR__, 2).'/vendor/autoload.php';

use App\Entity\{Agency, AgencyArtisan, Analysis, Anomaly, Artisan, Document, Housing, HousingCase, Intervention, Photo, Quote, QuoteLine, RepairRequest, RequestRecipient, User};
use App\Enum\DocumentKind;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\Dotenv\Dotenv;

function ensure(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

(new Dotenv())->bootEnv(dirname(__DIR__, 2).'/.env');
$kernel = new App\Kernel('test', true);
$kernel->boot();
$em = $kernel->getContainer()->get('doctrine')->getManager();
$connection = $em->getConnection();
ensure(str_ends_with($connection->getDatabase(), '_test'), 'Ce test exige une base suffixée _test.');
$connection->beginTransaction();
try {
    $agency = new Agency('REN99 Test');
    $secondAgency = new Agency('REN99 Second');
    $user = new User($agency, uniqid('agent-', true).'@example.test', 'test-hash');
    $artisanUser = new User(null, uniqid('artisan-', true).'@example.test', 'test-hash', ['ROLE_ARTISAN']);
    $secondArtisanUser = new User(null, uniqid('artisan-', true).'@example.test', 'test-hash', ['ROLE_ARTISAN']);
    $artisan = new Artisan($artisanUser, 'Artisan indépendant');
    $secondArtisan = new Artisan($secondArtisanUser, 'Deuxième artisan');
    $housing = new Housing($agency, uniqid('TEST-'), '1 rue du test', 'Appartement', '45.75');
    $case = new HousingCase($housing, 'Dossier initial', $user);
    $document = new Document($case, $user, DocumentKind::PHOTO, 'test.jpg', uniqid('test/'), 'image/jpeg', 123);
    $photo = new Photo($document);
    $analysis = new Analysis($case, new DateTimeImmutable(), 'test-model', 'Synthèse test');
    $anomaly = new Anomaly($analysis, 'Humidité');
    $request = new RepairRequest($case, $user, 'Réparation');
    $request->addAnomaly($anomaly);
    $recipient = new RequestRecipient($request, $artisan);
    $secondRecipient = new RequestRecipient($request, $secondArtisan);
    $quote = new Quote($recipient, 'EUR');
    $line = new QuoteLine($quote, 'Réparation', '2.00', '45.50', '20.00');
    $intervention = new Intervention($quote);
    $entities = [$agency, $secondAgency, $user, $artisanUser, $secondArtisanUser, $artisan, $secondArtisan, $housing, $case, $document, $photo, $analysis, $anomaly, $request, $recipient, $secondRecipient, $quote, $line, $intervention, new AgencyArtisan($agency, $artisan, true), new AgencyArtisan($secondAgency, $artisan, true)];
    foreach ($entities as $entity) {
        $em->persist($entity);
    }
    $em->flush();
    $lineId = $line->getId();
    $quoteId = $quote->getId();
    $housingId = $housing->getId();
    $userId = $user->getId();
    $em->clear();
    ensure($em->find(QuoteLine::class, $lineId)->getUnitPriceExclTax() === '45.50', 'Précision décimale perdue.');
    ensure($em->find(Quote::class, $quoteId)->getStatus() === App\Enum\DecisionStatus::PENDING, 'Enum non restaurée.');
    ensure((int) $connection->fetchOne('SELECT COUNT(*) FROM agency_artisan WHERE artisan_id = ?', [$artisan->getId()]) === 2, 'Partenariat multiple non persisté.');

    // Raw SQL intentionally checks the database constraint, not just PHP validation.
    try {
        $connection->executeStatement('INSERT INTO housing_case (housing_id, created_by_id, title, created_at) VALUES (?, ?, ?, NOW())', [$housingId, $userId, 'Second actif interdit']);
        throw new RuntimeException('Deux dossiers actifs acceptés par MySQL.');
    } catch (UniqueConstraintViolationException) {
    }
    $connection->executeStatement('UPDATE housing_case SET closed_at = NOW() WHERE id = ?', [$case->getId()]);
    $connection->executeStatement('INSERT INTO housing_case (housing_id, created_by_id, title, created_at) VALUES (?, ?, ?, NOW())', [$housingId, $userId, 'Nouveau traitement']);
    ensure((int) $connection->fetchOne('SELECT COUNT(*) FROM housing_case WHERE housing_id = ?', [$housingId]) === 2, 'Historique des dossiers incorrect.');
    $connection->executeStatement("UPDATE request_recipient SET status = 'accepted' WHERE id = ?", [$recipient->getId()]);
    try {
        $connection->executeStatement("UPDATE request_recipient SET status = 'accepted' WHERE id = ?", [$secondRecipient->getId()]);
        throw new RuntimeException('Deux acceptations acceptées par MySQL.');
    } catch (UniqueConstraintViolationException) {
    }
    echo "OK MySQL : persistance, enums, décimaux, agences multiples, historique et contraintes d'unicité.\n";
} finally {
    $connection->rollBack();
    $kernel->shutdown();
}
