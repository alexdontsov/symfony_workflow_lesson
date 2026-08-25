<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Order;

final readonly class OrderApiPresenter
{
    public function __construct(
        private OrderWorkflowService $orderWorkflow,
    ) {
    }

    /**
     * @return array{
     *     id: int|null,
     *     description: string|null,
     *     status: string,
     *     createdAt: string,
     *     availableTransitions: list<string>
     * }
     */
    public function present(Order $order): array
    {
        return [
            'id' => $order->getId(),
            'description' => $order->getDescription(),
            'status' => $order->getStatus()->value,
            'createdAt' => $order->getCreatedAt()->format(\DateTimeInterface::ATOM),
            'availableTransitions' => $this->orderWorkflow->getEnabledTransitions($order),
        ];
    }
}
