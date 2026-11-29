<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class QuantitePanier
{
    public function __construct(
        #[Assert\PositiveOrZero(message: 'La quantité doit être positive.')]
        #[Assert\LessThanOrEqual(1000, message: 'La quantité est trop élevée.')]
        public int $quantite = 1,
    ) {
    }
}
