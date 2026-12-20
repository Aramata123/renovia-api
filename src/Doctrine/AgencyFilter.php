<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

/** Agency staff queries only; cross-agency sharing must use explicit authorized services. */
final class AgencyFilter extends SQLFilter
{
    public function addFilterConstraint(ClassMetadata $targetEntity, string $targetTableAlias): string
    {
        $agency = $this->getParameter('agency_id');
        $cases = "SELECT c.id FROM housing_case c JOIN housing h ON h.id = c.housing_id WHERE h.agency_id = $agency";
        $requests = "SELECT r.id FROM repair_request r WHERE r.housing_case_id IN ($cases)";
        $recipients = "SELECT rr.id FROM request_recipient rr WHERE rr.request_id IN ($requests)";
        $quotes = "SELECT q.id FROM repair_quote q WHERE q.recipient_id IN ($recipients)";
        $leaf = match ($targetEntity->getName()) {
            \App\Entity\WorkflowHistory::class => "$targetTableAlias.agency_id = $agency",
            \App\Entity\Agency::class => "$targetTableAlias.id = $agency",
            \App\Entity\AgencyArtisan::class => "$targetTableAlias.agency_id = $agency",
            \App\Entity\Anomaly::class => "$targetTableAlias.analysis_id IN (SELECT a.id FROM analysis a WHERE a.housing_case_id IN ($cases))",
            \App\Entity\Photo::class => "$targetTableAlias.document_id IN (SELECT d.id FROM source_document d WHERE d.housing_case_id IN ($cases))",
            \App\Entity\RequestRecipient::class => "$targetTableAlias.request_id IN ($requests)",
            \App\Entity\Quote::class => "$targetTableAlias.recipient_id IN ($recipients)",
            \App\Entity\QuoteLine::class, \App\Entity\Intervention::class => "$targetTableAlias.quote_id IN ($quotes)",
            default => null,
        };
        if ($leaf !== null) {
            return $leaf;
        }
        $column = match ($targetEntity->getName()) {
            \App\Entity\Housing::class => 'agency_id',
            \App\Entity\HousingCase::class => 'housing_id',
            \App\Entity\Document::class, \App\Entity\Analysis::class, \App\Entity\RepairRequest::class => 'housing_case_id',
            default => null,
        };
        if ($column === null) {
            return '';
        }
        return match ($column) {
            'agency_id' => "$targetTableAlias.agency_id = $agency",
            'housing_id' => "$targetTableAlias.housing_id IN (SELECT h.id FROM housing h WHERE h.agency_id = $agency)",
            default => "$targetTableAlias.housing_case_id IN (SELECT c.id FROM housing_case c JOIN housing h ON h.id = c.housing_id WHERE h.agency_id = $agency)",
        };
    }
}
