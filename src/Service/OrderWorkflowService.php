<?php

namespace App\Service;

use App\Entity\Order;
use Symfony\Component\Workflow\Exception\LogicException;
use Symfony\Component\Workflow\WorkflowInterface;

final readonly class OrderWorkflowService
{
    public function __construct(
        private WorkflowInterface $orderStateMachine,
    ) {
    }

    /**
     * @return list<string>
     */
    public function getEnabledTransitions(Order $order): array
    {
        return array_map(
            static fn ($transition) => $transition->getName(),
            $this->orderStateMachine->getEnabledTransitions($order),
        );
    }

    public function apply(Order $order, string $transition): void
    {
        if (!$this->orderStateMachine->can($order, $transition)) {
            throw new LogicException(sprintf(
                'Transition "%s" is not allowed for order #%s in status "%s".',
                $transition,
                $order->getId() ?? 'new',
                $order->getStatus()->value,
            ));
        }

        $this->orderStateMachine->apply($order, $transition);
    }
}
