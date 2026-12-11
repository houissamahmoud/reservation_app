<?php

namespace App\Controller\Client;

use App\Repository\ChambreRepository;
use App\Entity\Commentaire;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(ChambreRepository $chambreRepository, Request $request): Response
    {
        $search = $request->query->get('search');
        $type = $request->query->get('type');
        $minPrice = $request->query->get('minPrice');
        $maxPrice = $request->query->get('maxPrice');

        $chambres = $chambreRepository->findWithFilters(
            $search, 
            $type, 
            $minPrice !== null && $minPrice !== '' ? (float) $minPrice : null, 
            $maxPrice !== null && $maxPrice !== '' ? (float) $maxPrice : null
        );

        return $this->render('client/home/index.html.twig', [
            'chambres' => $chambres,
            'search' => $search,
            'type' => $type,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
        ]);
    }

    #[Route('/chambre/{id}', name: 'app_chambre_show')]
    public function show(int $id, ChambreRepository $chambreRepository): Response
    {
        $chambre = $chambreRepository->find($id);

        if (!$chambre) {
            throw $this->createNotFoundException('Chambre non trouvée');
        }

        return $this->render('client/home/show.html.twig', [
            'chambre' => $chambre,
        ]);
    }

    #[Route('/chambre/{id}/comment', name: 'app_chambre_comment', methods: ['POST'])]
    public function addComment(int $id, Request $request, ChambreRepository $chambreRepository, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        
        $chambre = $chambreRepository->find($id);
        if (!$chambre) {
            throw $this->createNotFoundException('Chambre non trouvée');
        }

        $contenu = $request->request->get('contenu');
        $note = $request->request->get('note');

        if ($contenu && $note) {
            $comment = new Commentaire();
            $comment->setContenu($contenu);
            $comment->setNote((int)$note);
            $comment->setUser($this->getUser());
            $comment->setChambre($chambre);
            $comment->setDate(new \DateTime());

            $entityManager->persist($comment);
            $entityManager->flush();

            $this->addFlash('success', 'Merci pour votre commentaire !');
        }

        return $this->redirectToRoute('app_chambre_show', ['id' => $id]);
    }
}
