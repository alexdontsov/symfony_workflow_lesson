<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Order;
use App\Repository\OrderRepository;
use App\Service\OrderApiPresenter;
use App\Service\OrderWorkflowService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Workflow\Exception\LogicException;

#[Route('/api/orders')]
final class OrderController extends AbstractController
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly OrderWorkflowService $orderWorkflow,
        private readonly OrderApiPresenter $presenter,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'api_orders_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $payload = $this->decodeJsonBody($request);
        $description = isset($payload['description']) && is_string($payload['description'])
            ? $payload['description']
            : null;

        $order = new Order($description);
        $this->entityManager->persist($order);
        $this->entityManager->flush();

        return $this->json(
            $this->presenter->present($order),
            Response::HTTP_CREATED,
        );
    }

    #[Route('/{id}', name: 'api_orders_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        return $this->json($this->presenter->present($this->findOrder($id)));
    }

    #[Route('/{id}/transitions', name: 'api_orders_apply_transition', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function applyTransition(int $id, Request $request): JsonResponse
    {
        $payload = $this->decodeJsonBody($request);
        $transition = $payload['transition'] ?? null;

        if (!is_string($transition) || '' === trim($transition)) {
            throw new BadRequestHttpException('Field "transition" is required.');
        }

        $order = $this->findOrder($id);

        try {
            $this->orderWorkflow->apply($order, $transition);
            $this->entityManager->flush();
        } catch (LogicException $exception) {
            return $this->json([
                'error' => $exception->getMessage(),
                'availableTransitions' => $this->orderWorkflow->getEnabledTransitions($order),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json($this->presenter->present($order));
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonBody(Request $request): array
    {
        if ('' === $request->getContent()) {
            return [];
        }

        try {
            $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new BadRequestHttpException('Invalid JSON body.');
        }

        if (!is_array($payload)) {
            throw new BadRequestHttpException('JSON body must be an object.');
        }

        return $payload;
    }

    private function findOrder(int $id): Order
    {
        $order = $this->orderRepository->find($id);
        if (!$order instanceof Order) {
            throw new NotFoundHttpException(sprintf('Order #%d not found.', $id));
        }

        return $order;
    }
}
