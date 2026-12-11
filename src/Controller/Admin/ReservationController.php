<?php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Contrôleur de gestion des réservations pour l'administration.
 * Permet de lister, accepter, refuser ou supprimer des réservations.
 */
#[Route('/admin/reservations')]
#[IsGranted('ROLE_ADMIN')]
class ReservationController extends AbstractController
{
    /**
     * Liste toutes les réservations avec des filtres (recherche client, statut, dates).
     * 
     * @param ReservationRepository $reservationRepository
     * @param Request $request
     * @return Response
     */
    #[Route('/', name: 'admin_reservation_index', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository, Request $request): Response
    {
        // Récupération des paramètres de recherche et de filtrage
        $search = $request->query->get('search');
        $statut = $request->query->get('statut');
        $startDateStr = $request->query->get('startDate');
        $endDateStr = $request->query->get('endDate');

        // Conversion des chaînes de caractères en objets DateTime
        $startDate = $startDateStr ? new \DateTime($startDateStr) : null;
        $endDate = $endDateStr ? new \DateTime($endDateStr) : null;

        // Appel du repository avec les filtres
        $reservations = $reservationRepository->findWithFilters($search, $statut, $startDate, $endDate);

        return $this->render('admin/reservation/index.html.twig', [
            'reservations' => $reservations,
            'search' => $search,
            'statut' => $statut,
            'startDate' => $startDateStr,
            'endDate' => $endDateStr,
        ]);
    }

    /**
     * Approuve (accepte) une réservation.
     * 
     * @param Request $request
     * @param Reservation $reservation
     * @param EntityManagerInterface $entityManager
     * @return Response
     */
    #[Route('/{id}/approve', name: 'admin_reservation_approve', methods: ['POST'])]
    public function approve(Request $request, Reservation $reservation, EntityManagerInterface $entityManager): Response
    {
        // Vérification du token CSRF pour la sécurité de l'action POST
        if ($this->isCsrfTokenValid('approve'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            $reservation->setStatut('Acceptée');
            $entityManager->flush();
            $this->addFlash('success', 'Réservation acceptée.');
        }

        return $this->redirectToRoute('admin_reservation_index', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * Rejette (refuse) une réservation.
     * 
     * @param Request $request
     * @param Reservation $reservation
     * @param EntityManagerInterface $entityManager
     * @return Response
     */
    #[Route('/{id}/reject', name: 'admin_reservation_reject', methods: ['POST'])]
    public function reject(Request $request, Reservation $reservation, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('reject'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            $reservation->setStatut('Refusée');
            $entityManager->flush();
            $this->addFlash('danger', 'Réservation refusée.');
        }

        return $this->redirectToRoute('admin_reservation_index', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * Supprime définitivement une réservation de la base de données.
     * 
     * @param Request $request
     * @param Reservation $reservation
     * @param EntityManagerInterface $entityManager
     * @return Response
     */
    #[Route('/{id}', name: 'admin_reservation_delete', methods: ['POST'])]
    public function delete(Request $request, Reservation $reservation, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($reservation);
            $entityManager->flush();
            $this->addFlash('success', 'Réservation supprimée.');
        }

        return $this->redirectToRoute('admin_reservation_index', [], Response::HTTP_SEE_OTHER);
    }
}
