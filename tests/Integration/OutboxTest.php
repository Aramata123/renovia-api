<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\OutboxJob;
use App\Message\DeliverOutbox;
use App\MessageHandler\DeliverOutboxHandler;
use App\Integration\DatasetCollectorClient;
use App\Service\{AnalysisPipeline, CasePhotoPayload, NotificationRenderer};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class OutboxTest extends KernelTestCase
{
    public function testDuplicateDeliveryDoesNotResendEmail(): void
    {
        self::bootKernel(); $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class); $em->getConnection()->beginTransaction();
        try {
            $job = new OutboxJob('email.new_request', ['recipient' => 'artisan@example.test', 'context' => ['reference' => 42]]);
            $em->persist($job); $em->flush();
            $transport = $this->createMock(TransportInterface::class);
            $transport->expects(self::once())->method('send')->willReturn(null);
            $handler = new DeliverOutboxHandler($em, new NotificationRenderer('no-reply@example.test'), $transport, $container->get(AnalysisPipeline::class), $container->get(DatasetCollectorClient::class), $container->get(CasePhotoPayload::class));
            $handler(new DeliverOutbox($job->getId()));
            $handler(new DeliverOutbox($job->getId()));
            self::assertTrue($job->isDelivered());
        } finally { $em->getConnection()->rollBack(); }
    }
}
