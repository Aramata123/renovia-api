<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\DocumentKind;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'photo')]
class Photo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\OneToOne(targetEntity: Document::class)]
        #[ORM\JoinColumn(nullable: false, unique: true)]
        private Document $document,
    ) {
        if ($document->getKind() !== DocumentKind::PHOTO) {
            throw new \InvalidArgumentException('Une photo exige un document de type photo.');
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDocument(): Document
    {
        return $this->document;
    }
}
