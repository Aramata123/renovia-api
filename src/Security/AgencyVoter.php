<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\{Agency, Analysis, Anomaly, Document, Housing, HousingCase, Photo, User};
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** Server-side agency ownership; request parameters never choose the active tenant. */
final class AgencyVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, ['AGENCY_VIEW', 'AGENCY_EDIT', 'USER_MANAGE'], true)
            && ($subject instanceof Agency || $subject instanceof Housing || $subject instanceof HousingCase || $subject instanceof Document || $subject instanceof Photo || $subject instanceof Analysis || $subject instanceof Anomaly || $subject instanceof User);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User || !$user->isActive() || $user->getAgency() === null) {
            return false;
        }
        $agency = $this->agencyOf($subject);
        if ($agency === null || ($agency !== $user->getAgency() && ($agency->getId() === null || $agency->getId() !== $user->getAgency()->getId()))) {
            return false;
        }
        $roles = $user->getRoles();
        return $attribute === 'USER_MANAGE'
            ? in_array('ROLE_AGENCY_ADMIN', $roles, true)
            : (in_array('ROLE_AGENT', $roles, true) || in_array('ROLE_AGENCY_ADMIN', $roles, true));
    }

    private function agencyOf(mixed $subject): ?Agency
    {
        return match (true) {
            $subject instanceof Agency => $subject,
            $subject instanceof User, $subject instanceof Housing => $subject->getAgency(),
            $subject instanceof HousingCase => $subject->getHousing()->getAgency(),
            $subject instanceof Document, $subject instanceof Analysis => $subject->getHousingCase()->getHousing()->getAgency(),
            $subject instanceof Photo => $subject->getDocument()->getHousingCase()->getHousing()->getAgency(),
            $subject instanceof Anomaly => $subject->getAnalysis()->getHousingCase()->getHousing()->getAgency(),
            default => null,
        };
    }
}
