<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class PurchaseOrderDto
{
    #[Assert\NotBlank]
    public ?string $orderId = null;

    /**
     * @var OrderItemDto[]
     */
    #[Assert\Count(min: 1, minMessage: 'An order must contain at least one item.')]
    #[Assert\Valid]
    public array $items = [];
}
