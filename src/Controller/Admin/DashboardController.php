<?php

namespace App\Controller\Admin;

use App\Repository\ChambreRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use App\Repository\CommentaireRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Contrôleur du tableau de bord de l'administrateur.
 * Accessible uniquement par les utilisateurs ayant le rôle ROLE_ADMIN.
 */
#[IsGranted('ROLE_ADMIN')]
#[Route('/admin')]
final class DashboardController extends AbstractController
{
    /**
     * Affiche la page principale du tableau de bord avec les statistiques globales.
     * 
     * @param UserRepository $userRepository
     * @param ChambreRepository $chambreRepository
     * @param ReservationRepository $reservationRepository
     * @param CommentaireRepository $commentaireRepository
     * @return Response
     */
    #[Route('/dashboard', name: 'admin_dashboard')]
    public function index(
        UserRepository $userRepository,
        ChambreRepository $chambreRepository,
        ReservationRepository $reservationRepository,
        CommentaireRepository $commentaireRepository
    ): Response {
        // Compte le nombre total d'utilisateurs inscrits
        $totalUsers = $userRepository->count([]);

        // Compte le nombre d'administrateurs (ceux ayant ROLE_ADMIN dans leur JSON de rôles)
        $totalAdmins = $userRepository->createQueryBuilder('u')
            ->select('count(u.id)')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%"ROLE_ADMIN"%')
            ->getQuery()
            ->getSingleScalarResult();

        // Compte le nombre total de chambres disponibles dans le système
        $totalChambres = $chambreRepository->count([]);

        // Compte le nombre total de réservations effectuées
        $totalReservations = $reservationRepository->count([]);

        // Compte le nombre total de commentaires postés par les clients
        $totalCommentaires = $commentaireRepository->count([]);

        // Récupère les 5 dernières réservations pour l'affichage rapide (triées par ID décroissant)
        $recentReservations = $reservationRepository->findBy([], ['id' => 'DESC'], 5);

        // Envoie toutes les statistiques à la vue Twig pour affichage
        return $this->render('admin/dashboard/index.html.twig', [
            'total_users' => $totalUsers,
            'total_admins' => $totalAdmins,
            'total_chambres' => $totalChambres,
            'total_reservations' => $totalReservations,
            'total_commentaires' => $totalCommentaires,
            'recent_reservations' => $recentReservations,
        ]);
    }
}
