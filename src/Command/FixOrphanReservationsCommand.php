<?php

namespace App\Command;

use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:fix-orphans',
    description: 'Supprime les réservations dont la chambre n\'existe plus',
)]
class FixOrphanReservationsCommand extends Command
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        // On récupère toutes les réservations
        $reservations = $this->entityManager->getRepository(Reservation::class)->findAll();
        $count = 0;

        foreach ($reservations as $reservation) {
            try {
                // On tente d'accéder au nom de la chambre. 
                // Si la chambre n'existe plus en base, Doctrine jettera une exception EntityNotFoundException
                $name = $reservation->getChambre()->getNom();
            } catch (\Doctrine\ORM\EntityNotFoundException $e) {
                $io->warning("Réservation #{$reservation->getId()} orpheline trouvée. Suppression...");
                $this->entityManager->remove($reservation);
                $count++;
            }
        }

        $this->entityManager->flush();

        if ($count > 0) {
            $io->success("$count réservations orphelines ont été supprimées.");
        } else {
            $io->info("Aucune réservation orpheline trouvée.");
        }

        return Command::SUCCESS;
    }
}
