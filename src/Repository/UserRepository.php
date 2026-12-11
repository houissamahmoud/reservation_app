<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;


class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

   
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * @return User[] Returns an array of User objects
     */
    public function findWithFilters(?string $search = null, ?bool $onlyClients = false): array
    {
        $qb = $this->createQueryBuilder('u');

        if ($search) {
            $qb->andWhere('u.nom LIKE :search OR u.prenom LIKE :search OR u.email LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }

        if ($onlyClients) {
            // Clients are users who have exactly ROLE_USER
            $qb->andWhere('u.roles LIKE :role')
               ->setParameter('role', '%"ROLE_USER"%');
            
            // To ensure they ONLY have ROLE_USER, we can check the length or content 
            // but for simple cases, just having ROLE_USER is often enough.
            // If we want to exclude ADMINS:
            $qb->andWhere('u.roles NOT LIKE :adminRole')
               ->setParameter('adminRole', '%"ROLE_ADMIN"%');
        }

        return $qb->orderBy('u.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
