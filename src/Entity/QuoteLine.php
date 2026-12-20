<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'quote_line')]

class QuoteLine
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Quote::class)]
        #[ORM\JoinColumn(nullable: false)]
        private Quote $quote,
        #[ORM\Column(length: 255, nullable: false)]
        private string $description,
        #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
        private string $quantity,
        #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
        private string $unitPriceExclTax,
        #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
        private string $vatRate,
    ) {
        foreach ([[$quantity, 8], [$unitPriceExclTax, 10], [$vatRate, 3]] as [$amount, $integerDigits]) {
            if (!preg_match('/^\d{1,'.$integerDigits.'}(?:\.\d{1,2})?$/D', (string) $amount)) {
                throw new \InvalidArgumentException('Valeur décimale positive attendue, avec au plus deux décimales.');
            }
        }
        if ((float) $quantity <= 0 || (float) $vatRate > 100) {
            throw new \InvalidArgumentException('Quantité ou taux de TVA invalide.');
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQuote(): Quote
    {
        return $this->quote;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getQuantity(): string
    {
        return $this->quantity;
    }

    public function getUnitPriceExclTax(): string
    {
        return $this->unitPriceExclTax;
    }

    public function getVatRate(): string
    {
        return $this->vatRate;
    }

}
