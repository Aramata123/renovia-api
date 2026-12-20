<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\{Quote, RequestRecipient, User};
use App\Http\ApiInput;
use App\Security\BusinessAccess;
use App\Service\QuoteService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

final class QuoteController extends AbstractController
{
    #[Route('/api/v1/recipients/{id}/quotes', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function listForRecipient(int $id, #[CurrentUser] User $user, BusinessAccess $access, QuoteService $quotes, \Doctrine\ORM\EntityManagerInterface $em): JsonResponse
    {
        return $access->run(RequestRecipient::class, $id, $user, fn (RequestRecipient $recipient) => $this->json(['items' => array_map($quotes->view(...), $em->getRepository(Quote::class)->findBy(['recipient' => $recipient], ['id' => 'DESC'], 20))]));
    }

    #[Route('/api/v1/quotes', methods: ['GET'])]
    public function agencyList(Request $request, #[CurrentUser] User $user, ApiInput $input, QuoteService $quotes, \Doctrine\ORM\EntityManagerInterface $em): JsonResponse
    {
        $agency = $user->getAgency() ?? throw $this->createAccessDeniedException(); $this->denyAccessUnlessGranted('AGENCY_VIEW', $agency);
        $page = $input->page($request);
        return $this->json(['items' => array_map($quotes->view(...), $em->getRepository(Quote::class)->findBy([], ['id' => 'DESC'], 20, ($page - 1) * 20)), 'page' => $page]);
    }

    #[Route('/api/v1/recipients/{id}/quotes', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function submit(int $id, Request $request, #[CurrentUser] User $user, ApiInput $input, BusinessAccess $access, QuoteService $quotes): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ARTISAN');
        $data = $input->read($request, [
            'currency' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Regex('/^[A-Z]{3}$/D')],
            'lines' => [new Assert\Type('array'), new Assert\Count(min: 1, max: 100), new Assert\All(new Assert\Collection(fields: [
                'description' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 255)],
                'quantity' => [new Assert\NotNull(), new Assert\Type('string'), new Assert\Regex('/^\d{1,8}(?:\.\d{1,2})?$/D'), new Assert\Positive()],
                'unitPriceExclTax' => [new Assert\NotNull(), new Assert\Type('string'), new Assert\Regex('/^\d{1,10}(?:\.\d{1,2})?$/D')],
                'vatRate' => [new Assert\NotNull(), new Assert\Type('string'), new Assert\Regex('/^\d{1,3}(?:\.\d{1,2})?$/D'), new Assert\Range(min: 0, max: 100)],
            ]))],
        ]);
        return $access->run(RequestRecipient::class, $id, $user, fn (RequestRecipient $recipient) => $this->json($quotes->view($quotes->submit($recipient, $data['currency'], $data['lines'])), 201));
    }

    #[Route('/api/v1/quotes/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function detail(int $id, #[CurrentUser] User $user, BusinessAccess $access, QuoteService $quotes): JsonResponse
    {
        return $access->run(Quote::class, $id, $user, fn (Quote $quote) => $this->json($quotes->view($quote)));
    }

    #[Route('/api/v1/quotes/{id}/decision', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function decision(int $id, Request $request, #[CurrentUser] User $user, ApiInput $input, BusinessAccess $access, QuoteService $quotes): JsonResponse
    {
        $data = $input->read($request, ['decision' => new Assert\Choice(choices: ['accept', 'refuse'])]);
        return $access->run(Quote::class, $id, $user, function (Quote $quote) use ($quotes, $data, $user): JsonResponse {
            $intervention = $quotes->decide($quote, $data['decision'], $user);
            return $this->json(['id' => $quote->getId(), 'status' => $quote->getWorkflowState(), 'interventionId' => $intervention?->getId()]);
        }, agencyOnly: true);
    }
}
