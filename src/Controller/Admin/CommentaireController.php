<?php

namespace App\Controller\Admin;

use App\Entity\Commentaire;
use App\Repository\CommentaireRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Contrôleur de gestion des commentaires pour l'administration.
 * Permet de lister, visualiser et supprimer les commentaires des clients.
 */
#[Route('/admin/commentaires')]
#[IsGranted('ROLE_ADMIN')]
class CommentaireController extends AbstractController
{
    /**
     * Liste tous les commentaires présents en base de données.
     * 
     * @param CommentaireRepository $commentaireRepository
     * @return Response
     */
    #[Route('/', name: 'admin_commentaire_index', methods: ['GET'])]
    public function index(CommentaireRepository $commentaireRepository): Response
    {
        return $this->render('admin/commentaire/index.html.twig', [
            'commentaires' => $commentaireRepository->findAll(),
        ]);
    }

    /**
     * Affiche les détails d'un commentaire spécifique.
     * 
     * @param Commentaire $commentaire
     * @return Response
     */
    #[Route('/{id}', name: 'admin_commentaire_show', methods: ['GET'])]
    public function show(Commentaire $commentaire): Response
    {
        return $this->render('admin/commentaire/show.html.twig', [
            'commentaire' => $commentaire,
        ]);
    }

    /**
     * Supprime un commentaire.
     * 
     * @param Request $request
     * @param Commentaire $commentaire
     * @param EntityManagerInterface $entityManager
     * @return Response
     */
    #[Route('/{id}', name: 'admin_commentaire_delete', methods: ['POST'])]
    public function delete(Request $request, Commentaire $commentaire, EntityManagerInterface $entityManager): Response
    {
        // Vérification du jeton CSRF
        if ($this->isCsrfTokenValid('delete'.$commentaire->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($commentaire);
            $entityManager->flush();
            $this->addFlash('success', 'Commentaire supprimé avec succès.');
        }

        return $this->redirectToRoute('admin_commentaire_index', [], Response::HTTP_SEE_OTHER);
    }
}
