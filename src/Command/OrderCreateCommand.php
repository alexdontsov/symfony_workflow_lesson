<?php

namespace App\Command;

use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:order:create',
    description: 'Create a new order',
)]
final class OrderCreateCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('description', InputArgument::OPTIONAL, 'Order description');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $order = new Order($input->getArgument('description'));
        $this->entityManager->persist($order);
        $this->entityManager->flush();

        $io->success(sprintf(
            'Order #%d created with status "%s".',
            $order->getId(),
            $order->getStatus()->value,
        ));

        return Command::SUCCESS;
    }
}
