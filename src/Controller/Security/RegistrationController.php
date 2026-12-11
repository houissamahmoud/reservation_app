<?php

namespace App\Controller\Security;

use App\Entity\User;
use App\Form\RegistrationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Contrôleur gérant l'inscription des nouveaux utilisateurs.
 */
class RegistrationController extends AbstractController
{
    /**
     * Gère le formulaire d'inscription, le hachage du mot de passe et l'enregistrement en base de données.
     * 
     * @param Request $request La requête HTTP.
     * @param UserPasswordHasherInterface $userPasswordHasher Service pour sécuriser les mots de passe.
     * @param EntityManagerInterface $entityManager Gestionnaire d'entités de Doctrine.
     * @return Response
     */
    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): Response
    {
        // Initialise un nouvel objet User
        $user = new User();
        
        // Crée le formulaire basé sur RegistrationType
        $form = $this->createForm(RegistrationType::class, $user);
        
        // Analyse la requête (soumission du formulaire)
        $form->handleRequest($request);

        // Si le formulaire est soumis et valide (respecte les contraintes)
        if ($form->isSubmitted() && $form->isValid()) {
            
            // Hachage du mot de passe en clair récupéré du formulaire
            $user->setPassword(
                $userPasswordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData()
                )
            );

            // Prépare l'enregistrement de l'utilisateur
            $entityManager->persist($user);
            
            // Exécute la transaction SQL
            $entityManager->flush();

            // Redirection vers la page de connexion après succès
            return $this->redirectToRoute('app_login');
        }

        // Affiche la vue du formulaire d'inscription
        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}
