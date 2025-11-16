<?php

namespace App\Controller;

use App\Dto\PurchaseOrderDto;
use App\Entity\OrderItem;
use App\Entity\PurchaseOrder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Annotation\Route;

class OrderController extends AbstractController
{
    #[Route('/api/order', name: 'api_order_create', methods: ['POST'])]
    public function createOrder(
        #[MapRequestPayload] PurchaseOrderDto $dto,
        EntityManagerInterface $em
    ): JsonResponse {

        $purchaseOrder = new PurchaseOrder();

        $purchaseOrder->setOrderId($dto->orderId);
        foreach ($dto->items as $itemDto) {
            $orderItem = new OrderItem();
            $orderItem->setSku($itemDto->sku);
            $orderItem->setQuantity($itemDto->quantity);
            $purchaseOrder->addOrderItem($orderItem);
        }
        $em->persist($purchaseOrder);
        $em->flush();

        return $this->json(
            ['message' => 'Order created successfully!', 'orderId' => $dto->orderId],
            Response::HTTP_CREATED
        );
    }
}
