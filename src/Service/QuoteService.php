<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\{Intervention, Quote, QuoteLine, RequestRecipient, User};
use Brick\Math\{BigDecimal, RoundingMode};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class QuoteService
{
    public function __construct(private EntityManagerInterface $em, private TransitionService $transitions, private NotificationService $notifications) {}

    public function submit(RequestRecipient $recipient, string $currency, array $lines): Quote
    {
        return $this->em->wrapInTransaction(function () use ($recipient, $currency, $lines): Quote {
            $request = $recipient->getRequest(); $this->em->lock($request, LockMode::PESSIMISTIC_WRITE); $this->em->refresh($request);
            if ($recipient->getWorkflowState() !== 'accepted' || $request->getAcceptedArtisan()?->getId() !== $recipient->getArtisan()->getId()) { throw new ConflictHttpException('Accepter d’abord la demande.'); }
            $exists = $this->em->getConnection()->fetchOne("SELECT COUNT(*) FROM repair_quote WHERE recipient_id=? AND status IN ('pending','accepted')", [$recipient->getId()]);
            if ((int) $exists > 0) { throw new ConflictHttpException('Un devis est déjà en attente ou accepté.'); }
            $quote = new Quote($recipient, $currency); $this->em->persist($quote);
            foreach ($lines as $line) { $this->em->persist(new QuoteLine($quote, $line['description'], $line['quantity'], $line['unitPriceExclTax'], $line['vatRate'])); }
            $this->em->flush();
            $this->notifications->queue('quote_received', $request->getCreatedBy(), ['reference' => $quote->getId()]);
            return $quote;
        });
    }

    public function decide(Quote $quote, string $decision, User $actor): ?Intervention
    {
        return $this->em->wrapInTransaction(function () use ($quote, $decision, $actor): ?Intervention {
            $request = $quote->getRecipient()->getRequest(); $this->em->lock($request, LockMode::PESSIMISTIC_WRITE); $this->em->refresh($quote);
            $this->transitions->apply($quote, $decision, $actor);
            $this->notifications->queue($decision === 'accept' ? 'quote_accepted' : 'quote_refused', $quote->getRecipient()->getArtisan()->getUser(), ['reference' => $quote->getId()]);
            if ($decision !== 'accept') { return null; }
            $exists = $this->em->getConnection()->fetchOne("SELECT COUNT(*) FROM repair_quote q JOIN request_recipient rr ON rr.id=q.recipient_id WHERE rr.request_id=? AND q.status='accepted'", [$request->getId()]);
            if ((int) $exists > 0) { throw new ConflictHttpException('Un devis a déjà été accepté pour cette demande.'); }
            $intervention = new Intervention($quote); $this->em->persist($intervention); $this->em->flush();
            return $intervention;
        });
    }

    public function view(Quote $quote): array
    {
        $lines = $this->em->getRepository(QuoteLine::class)->findBy(['quote' => $quote], ['id' => 'ASC']);
        $net = BigDecimal::of('0.00'); $tax = BigDecimal::of('0.00'); $items = [];
        foreach ($lines as $line) {
            $subtotal = BigDecimal::of($line->getQuantity())->multipliedBy($line->getUnitPriceExclTax())->toScale(2, RoundingMode::HalfUp);
            $vat = $subtotal->multipliedBy($line->getVatRate())->dividedBy('100', 2, RoundingMode::HalfUp);
            $net = $net->plus($subtotal); $tax = $tax->plus($vat);
            $items[] = ['description' => $line->getDescription(), 'quantity' => $line->getQuantity(), 'unitPriceExclTax' => $line->getUnitPriceExclTax(), 'vatRate' => $line->getVatRate(), 'net' => (string) $subtotal, 'tax' => (string) $vat];
        }
        return ['id' => $quote->getId(), 'recipientId' => $quote->getRecipient()->getId(), 'status' => $quote->getWorkflowState(), 'currency' => $quote->getCurrency(), 'lines' => $items, 'net' => (string) $net, 'tax' => (string) $tax, 'total' => (string) $net->plus($tax)];
    }
}
