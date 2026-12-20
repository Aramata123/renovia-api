<?php

declare(strict_types=1);

namespace App\Workflow;

use App\Entity\Agency;

interface WorkflowSubject
{
    public function getId(): ?int;
    public function getAgency(): Agency;
    public function getWorkflowState(): string;
    public function setWorkflowState(string $state): void;
}
