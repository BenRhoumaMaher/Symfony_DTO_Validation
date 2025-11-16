<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class OrderItemDto
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, minMessage: 'Sku must be at least 3 characters long')]
    public ?string $sku = null;

    #[Assert\NotBlank]
    #[Assert\Range(min: 1, max: 100, notInRangeMessage: 'Quantity must be between 1 and 100')]
    public ?int $quantity = null;
}
