<?php

namespace App\Controller\Admin;

use App\Entity\Chambre;
use App\Entity\Image;
use App\Form\ChambreType;
use App\Repository\ChambreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Contrôleur de gestion des chambres pour l'administration.
 * Permet d'ajouter, modifier, lister et supprimer des chambres.
 */
#[Route('/admin/chambres')]
#[IsGranted('ROLE_ADMIN')]
class ChambreController extends AbstractController
{
    /**
     * Liste toutes les chambres avec des options de filtrage (recherche, type, prix).
     * 
     * @param ChambreRepository $chambreRepository
     * @param Request $request
     * @return Response
     */
    #[Route('/', name: 'admin_chambre_index', methods: ['GET'])]
    public function index(ChambreRepository $chambreRepository, Request $request): Response
    {
        // Récupération des paramètres de filtrage depuis l'URL (query parameters)
        $search = $request->query->get('search');
        $type = $request->query->get('type');
        $minPrice = $request->query->get('minPrice');
        $maxPrice = $request->query->get('maxPrice');

        // Appel de la méthode personnalisée du repository pour filtrer les résultats
        $chambres = $chambreRepository->findWithFilters(
            $search, 
            $type, 
            $minPrice !== null && $minPrice !== '' ? (float) $minPrice : null, 
            $maxPrice !== null && $maxPrice !== '' ? (float) $maxPrice : null
        );

        // Rendu de la vue avec la liste des chambres et les filtres actuels
        return $this->render('admin/chambre/index.html.twig', [
            'chambres' => $chambres,
            'search' => $search,
            'type' => $type,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
        ]);
    }

    /**
     * Gère la création d'une nouvelle chambre et l'upload de ses images.
     * 
     * @param Request $request
     * @param EntityManagerInterface $entityManager
     * @param SluggerInterface $slugger
     * @return Response
     */
    #[Route('/new', name: 'admin_chambre_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $chambre = new Chambre();
        $form = $this->createForm(ChambreType::class, $chambre);
        $form->handleRequest($request);

        // Si le formulaire est soumis et valide
        if ($form->isSubmitted() && $form->isValid()) {
            // Récupération des fichiers images uploadés
            $imageFiles = $form->get('imageFiles')->getData();
            if ($imageFiles) {
                foreach ($imageFiles as $imageFile) {
                    // Création d'un nom de fichier sécurisé et unique
                    $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                    $safeFilename = $slugger->slug($originalFilename);
                    $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

                    try {
                        // Déplacement du fichier vers le dossier de destination configuré
                        $imageFile->move(
                            $this->getParameter('chambres_images_directory'),
                            $newFilename
                        );
                        // Création de l'entité Image liée à la chambre
                        $image = new Image();
                        $image->setUrl($newFilename);
                        $chambre->addImage($image);
                    } catch (FileException $e) {
                        $this->addFlash('error', 'Erreur lors de l\'upload de l\'image.');
                    }
                }
            }

            // Enregistrement en base de données
            $entityManager->persist($chambre);
            $entityManager->flush();

            $this->addFlash('success', 'Chambre ajoutée avec succès.');

            return $this->redirectToRoute('admin_chambre_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/chambre/new.html.twig', [
            'chambre' => $chambre,
            'form' => $form,
        ]);
    }

    /**
     * Gère la modification d'une chambre existante.
     * 
     * @param Request $request
     * @param Chambre $chambre L'entité chargée automatiquement par Symfony via l'ID dans l'URL.
     * @param EntityManagerInterface $entityManager
     * @param SluggerInterface $slugger
     * @return Response
     */
    #[Route('/{id}/edit', name: 'admin_chambre_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Chambre $chambre, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $form = $this->createForm(ChambreType::class, $chambre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFiles = $form->get('imageFiles')->getData();
            if ($imageFiles) {
                foreach ($imageFiles as $imageFile) {
                    $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                    $safeFilename = $slugger->slug($originalFilename);
                    $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

                    try {
                        $imageFile->move(
                            $this->getParameter('chambres_images_directory'),
                            $newFilename
                        );
                        $image = new Image();
                        $image->setUrl($newFilename);
                        $chambre->addImage($image);
                    } catch (FileException $e) {
                        $this->addFlash('error', 'Erreur lors de l\'upload de l\'image.');
                    }
                }
            }

            // Mise à jour de la base de données
            $entityManager->flush();

            $this->addFlash('success', 'Chambre modifiée avec succès.');

            return $this->redirectToRoute('admin_chambre_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/chambre/edit.html.twig', [
            'chambre' => $chambre,
            'form' => $form,
        ]);
    }

    /**
     * Gère la suppression d'une chambre.
     * 
     * @param Request $request
     * @param Chambre $chambre
     * @param EntityManagerInterface $entityManager
     * @return Response
     */
    #[Route('/{id}', name: 'admin_chambre_delete', methods: ['POST'])]
    public function delete(Request $request, Chambre $chambre, EntityManagerInterface $entityManager): Response
    {
        // Vérification du jeton CSRF pour la sécurité
        if ($this->isCsrfTokenValid('delete'.$chambre->getId(), $request->getPayload()->getString('_token'))) {
            // Vérifie si la chambre a des réservations en cours avant de supprimer
            if ($chambre->getReservations()->count() > 0) {
                $this->addFlash('error', 'Impossible de supprimer cette chambre car elle est liée à des réservations existantes.');
                return $this->redirectToRoute('admin_chambre_index');
            }

            // Suppression physique
            $entityManager->remove($chambre);
            $entityManager->flush();
            $this->addFlash('success', 'Chambre supprimée avec succès.');
        }

        return $this->redirectToRoute('admin_chambre_index', [], Response::HTTP_SEE_OTHER);
    }
}
