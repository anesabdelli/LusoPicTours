<?php

// src/Repository/PaymentRepository.php

namespace App\Repository;

use App\Entity\Payment;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

class PaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Payment::class);
    }

    /**
     * Returns a query builder for payments related to services owned by a professional user.
     */
    public function findPaymentsForProfessional(User $user): QueryBuilder
    {
        return $this->createQueryBuilder('p')
            ->join('p.booking', 'b')
            ->join('b.service', 's')
            ->join('s.professionalProfile', 'pp')
            ->join('pp.userProfile', 'u')
            ->where('u = :user')
            ->andWhere('p.method IN (:methods)')
            ->setParameter('user', $user)
            ->setParameter('methods', ['stripe', 'paypal', 'other']) // valid only
            ->orderBy('p.date', 'DESC');
    }

    public function getUserPaymentsQuery($user): \Doctrine\ORM\Query
    {
        return $this->createQueryBuilder('p')
            ->join('p.booking', 'b')
            ->where('b.client = :user')
            ->setParameter('user', $user)
            ->orderBy('p.date', 'DESC')
            ->getQuery();
    }

}
