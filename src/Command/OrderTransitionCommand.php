<?php

namespace App\Command;

use App\Entity\Order;
use App\Repository\OrderRepository;
use App\Service\OrderWorkflowService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:order:transition',
    description: 'Apply a workflow transition to an order',
)]
final class OrderTransitionCommand extends Command
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly OrderWorkflowService $orderWorkflow,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('order-id', InputArgument::REQUIRED, 'Order ID')
            ->addArgument('transition', InputArgument::REQUIRED, 'Transition name (submit, pay, process, ship, deliver, cancel, refund)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $order = $this->orderRepository->find($input->getArgument('order-id'));
        if (!$order instanceof Order) {
            $io->error('Order not found.');

            return Command::FAILURE;
        }

        $transition = (string) $input->getArgument('transition');

        try {
            $this->orderWorkflow->apply($order, $transition);
            $this->entityManager->flush();
        } catch (\LogicException $exception) {
            $io->error($exception->getMessage());
            $io->note('Available transitions: '.implode(', ', $this->orderWorkflow->getEnabledTransitions($order)));

            return Command::FAILURE;
        }

        $io->success(sprintf(
            'Order #%d is now in status "%s".',
            $order->getId(),
            $order->getStatus()->value,
        ));

        return Command::SUCCESS;
    }
}
