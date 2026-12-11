<?php

namespace App\Controller\Security;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Contrôleur gérant l'authentification des utilisateurs (Connexion et Déconnexion).
 */
class SecurityController extends AbstractController
{
    /**
     * Gère l'affichage du formulaire de connexion et les erreurs d'authentification.
     * 
     * @param AuthenticationUtils $authenticationUtils Utilitaire pour récupérer les erreurs et le dernier nom d'utilisateur.
     * @return Response La réponse HTTP (rendu de la page login).
     */
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Redirige l'utilisateur s'il est déjà connecté
        // if ($this->getUser()) {
        //     return $this->redirectToRoute('target_path');
        // }

        // Récupère l'erreur de connexion s'il y en a une
        $error = $authenticationUtils->getLastAuthenticationError();
        
        // Récupère le dernier nom d'utilisateur (email) saisi par l'utilisateur
        $lastUsername = $authenticationUtils->getLastUsername();

        // Affiche la page de connexion avec les données nécessaires
        return $this->render('security/login.html.twig', ['last_username' => $lastUsername, 'error' => $error]);
    }

    /**
     * Gère la déconnexion de l'utilisateur.
     * Cette méthode peut rester vide car Symfony intercepte la route pour fermer la session.
     */
    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('Cette méthode sera interceptée par le pare-feu de Symfony (firewall).');
    }
}
